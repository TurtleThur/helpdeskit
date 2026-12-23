<?php

namespace Tests\Feature;

use App\Models\HelpdeskNotification;
use App\Models\KnowledgeArticle;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ChatbotService;
use App\Services\TicketService;
use App\Support\TicketStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class RevisionTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    public function test_status_is_automatic_and_capacity_is_three_with_queue(): void
    {
        Carbon::setTestNow('2026-11-16 10:00:00');
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $user = $this->makeUser();
        $service = app(TicketService::class);

        $this->assertSame('ready', $technician->fresh()->presenceStatus());
        $tickets = collect(range(1, 4))->map(fn () => $service->create($user, $this->ticketPayload($category)));

        $this->assertSame('busy', $technician->fresh()->presenceStatus());
        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $tickets[3]->status);

        $service->changeStatus($tickets[0], TicketStatus::RESOLVED, $user);
        $this->assertSame($technician->id, $tickets[3]->fresh()->assigned_technician_id);

        $technician->user->update(['is_active' => false]);
        $this->assertSame('offline', $technician->fresh()->presenceStatus());

        $technician->user->update(['is_active' => true]);
        Carbon::setTestNow('2026-11-16 23:59:59.5');
        $technician->schedules()->update(['end_time' => '16:00:00']);
        $this->assertSame('offline', $technician->fresh()->presenceStatus());
        Carbon::setTestNow();
    }

    public function test_manual_assignment_cannot_bypass_specialization_and_keeps_old_assignment(): void
    {
        $network = $this->makeCategory();
        $owner = $this->makeTechnician($network);
        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($network));
        $outsider = $this->makeTechnician($this->makeCategory());

        $this->actingAs($this->makeUser('admin'))
            ->post(route('admin.tickets.assign', $ticket), ['technician_id' => $outsider->id, 'force' => 1])
            ->assertSessionHas('error');

        $this->assertSame($owner->id, $ticket->fresh()->assigned_technician_id);
        $this->assertSame(TicketStatus::ASSIGNED, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->activeAssignment);
    }

    public function test_technician_cancels_and_user_resubmits_the_same_ticket(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $user = $this->makeUser();
        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));
        $number = $ticket->ticket_number;

        $this->actingAs($technician->user)
            ->post(route('technician.tickets.cancel', $ticket), ['reason' => 'Butuh data tambahan'])
            ->assertRedirect(route('technician.tickets.index'));
        $this->assertSame(TicketStatus::CANCELLED, $ticket->fresh()->status);
        $histories = $ticket->statusHistories()->count();

        $this->actingAs($user)->post(route('user.tickets.resubmit', $ticket));

        $this->assertSame($number, $ticket->fresh()->ticket_number);
        $this->assertDatabaseCount('tickets', 1);
        $this->assertGreaterThan($histories, $ticket->statusHistories()->count());
        $this->assertSame(TicketStatus::ASSIGNED, $ticket->fresh()->status);
    }

    public function test_manual_accept_and_presence_routes_are_gone(): void
    {
        foreach (['technician.tickets.accept', 'technician.tickets.reject', 'technician.presence.update'] as $name) {
            $this->assertFalse(Route::has($name), $name);
        }
    }

    public function test_technician_deletes_only_own_messages_and_admin_only_monitors(): void
    {
        Storage::fake('local');
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $user = $this->makeUser();
        $admin = $this->makeUser('admin');
        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));

        $fromUser = $ticket->messages()->create(['sender_id' => $user->id, 'body' => 'Dari pelapor']);
        $this->actingAs($technician->user)->postJson(route('tickets.messages.store', $ticket), [
            'body' => 'Foto hasil cek',
            'files' => [UploadedFile::fake()->create('a.jpg', 5, 'image/jpeg')],
        ])->assertOk();
        $mine = $ticket->messages()->where('sender_id', $technician->user_id)->firstOrFail();
        $path = $mine->attachments()->value('path');

        $this->actingAs($admin)->postJson(route('tickets.messages.store', $ticket), ['body' => 'ikut'])->assertForbidden();
        $this->actingAs($admin)->deleteJson(route('tickets.messages.destroy', [$ticket, $mine]))->assertForbidden();
        $this->actingAs($admin)->postJson(route('tickets.messages.read', $ticket))->assertOk();
        $this->assertNull($fromUser->fresh()->read_at);
        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))
            ->assertOk()->assertSee('Foto hasil cek')->assertSee('Mode pemantauan')->assertDontSee('id="chatForm"', false);

        $this->actingAs($user)->deleteJson(route('tickets.messages.destroy', [$ticket, $mine]))->assertForbidden();
        $this->actingAs($technician->user)->deleteJson(route('tickets.messages.destroy', [$ticket, $fromUser]))->assertForbidden();
        $this->actingAs($technician->user)->deleteJson(route('tickets.messages.destroy', [$ticket, $mine]))->assertOk();

        $this->assertSoftDeleted($mine);
        Storage::disk('local')->assertMissing($path);
        $this->assertFalse(HelpdeskNotification::where('message', 'like', '%Foto hasil cek%')->exists());
        $this->actingAs($user)->getJson(route('tickets.messages', $ticket))->assertJsonPath('deleted_ids.0', $mine->id);
    }

    public function test_sidebar_highlights_only_one_menu_and_history_menu_is_removed(): void
    {
        $html = $this->actingAs($this->makeUser())->get(route('user.tickets.create'))->assertOk()->getContent();
        preg_match('/<nav class="sidebar-nav">(.*?)<\/nav>/s', $html, $nav);
        $this->assertSame(1, substr_count($nav[1], 'class="active"'));

        $technician = $this->makeTechnician($this->makeCategory());
        $this->actingAs($technician->user)->get(route('technician.tickets.index'))
            ->assertOk()->assertDontSee('Riwayat Tiket')->assertDontSee('tab=history');
    }

    public function test_notification_pagination_uses_bootstrap_markup(): void
    {
        $user = $this->makeUser();
        foreach (range(1, 25) as $i) {
            HelpdeskNotification::create(['user_id' => $user->id, 'type' => 'ticket_status', 'title' => 'T'.$i, 'message' => 'M']);
        }

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertOk()->assertSee('page-link', false)->assertDontSee('<svg', false);
    }

    public function test_feed_state_changes_when_a_ticket_changes(): void
    {
        $category = $this->makeCategory();
        $this->makeTechnician($category);
        $user = $this->makeUser();
        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));
        $before = $this->actingAs($user)->getJson(route('notifications.feed'))->json('state');

        $ticket->update(['status' => TicketStatus::IN_PROGRESS]);

        $this->assertNotSame($before, $this->actingAs($user)->getJson(route('notifications.feed'))->json('state'));
    }

    public function test_every_main_page_renders_for_each_role(): void
    {
        $this->seed();
        $pages = [
            'admin@helpdesk.test' => ['admin.dashboard', 'admin.tickets.index', 'admin.technicians.index', 'admin.technicians.create', 'admin.schedules.index', 'admin.users.index', 'admin.categories.index', 'admin.articles.index', 'admin.reports.index', 'admin.audit.index', 'notifications.index', 'profile.edit'],
            'andi@helpdesk.test' => ['technician.dashboard', 'technician.tickets.index', 'notifications.index', 'profile.edit'],
            'budi@helpdesk.test' => ['user.dashboard', 'user.tickets.index', 'user.tickets.create', 'user.chatbot.index', 'notifications.index', 'profile.edit'],
        ];

        foreach ($pages as $email => $routes) {
            $user = User::where('email', $email)->firstOrFail();
            foreach ($routes as $route) {
                $this->actingAs($user)->get(route($route))->assertOk();
            }
            foreach (Ticket::visibleTo($user)->get() as $ticket) {
                $this->actingAs($user)->get($ticket->detailUrl($user))->assertOk();
            }
        }

        $budi = User::where('email', 'budi@helpdesk.test')->firstOrFail();
        $this->actingAs($budi)->get(route('user.chatbot.show', $budi->chatbotSessions()->firstOrFail()))->assertOk();
        $technician = User::where('email', 'andi@helpdesk.test')->firstOrFail()->technician;
        $this->actingAs(User::where('email', 'admin@helpdesk.test')->firstOrFail())
            ->get(route('admin.technicians.edit', $technician))->assertOk();
    }

    public function test_chatbot_greets_and_guides_step_by_step(): void
    {
        $category = $this->makeCategory(['name' => 'Printer']);
        KnowledgeArticle::create([
            'category_id' => $category->id, 'title' => 'Printer tidak mencetak', 'question' => 'Printer diam',
            'answer' => "1. Periksa daya.\n2. Periksa kertas.", 'keywords' => 'printer, cetak', 'is_active' => true,
        ]);
        $bot = app(ChatbotService::class);
        $session = $bot->startSession($this->makeUser());

        $this->assertStringNotContainsString('knowledge base', $bot->ask($session, 'halo')->content);
        $first = $bot->ask($session, 'printer gak bisa ngeprint')->content;
        $this->assertStringContainsString('Langkah 1 dari 2', $first);
        $this->assertStringNotContainsString('Periksa kertas', $first);
        $this->assertStringContainsString('Langkah 2 dari 2', $bot->ask($session, 'masih belum bisa')->content);
        $this->assertStringContainsString('teknisi', $bot->ask($session, 'tetap gagal')->content);
    }

    public function test_chatbot_uses_api_with_history_and_falls_back_on_failure(): void
    {
        config(['helpdesk.chatbot.mode' => 'api', 'helpdesk.chatbot.api_key' => 'kunci-rahasia-uji']);
        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => 'Jawaban dari AI']]]])
            ->push([], 500);
        $bot = app(ChatbotService::class);
        $user = $this->makeUser();
        $session = $bot->startSession($user);

        $this->assertSame('Jawaban dari AI', $bot->ask($session, 'halo')->content);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer kunci-rahasia-uji')
            && collect($request['messages'])->last()['content'] === 'halo');
        $fallback = $bot->ask($session, 'hai')->content;
        $this->assertNotSame('Jawaban dari AI', $fallback);
        $this->assertNotEmpty($fallback);
        $this->actingAs($user)->get(route('user.chatbot.show', $session))->assertOk()->assertDontSee('kunci-rahasia-uji');
    }
}
