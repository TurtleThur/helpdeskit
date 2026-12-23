<?php

namespace Tests\Feature;

use App\Models\ScheduleException;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\WorkSchedule;
use App\Services\TicketAssignmentService;
use App\Services\TicketService;
use App\Support\TicketStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class QueueScheduleRevisionTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-16 09:00:00'); // Senin, Shift 1
        config(['helpdesk.aging.interval_minutes' => 60, 'helpdesk.aging.max_boost' => 3]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_user_deletes_only_own_message_and_its_own_attachment(): void
    {
        Storage::fake('local');
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $user = $this->makeUser();
        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));
        $send = fn (string $body) => $this->actingAs($user)->postJson(route('tickets.messages.store', $ticket), [
            'body' => $body, 'files' => [UploadedFile::fake()->create($body.'.jpg', 3, 'image/jpeg')],
        ])->assertOk();
        $send('pertama');
        $send('kedua');
        [$first, $second] = $ticket->messages()->orderBy('id')->get()->all();
        $firstPath = $first->attachments()->value('path');
        $secondPath = $second->attachments()->value('path');
        $reply = $ticket->messages()->create(['sender_id' => $technician->user_id, 'body' => 'balasan']);

        $this->actingAs($user)->get(route('user.tickets.show', $ticket))
            ->assertSee(route('tickets.messages.destroy', [$ticket, $first]), false)
            ->assertDontSee(route('tickets.messages.destroy', [$ticket, $reply]), false);
        $this->actingAs($user)->deleteJson(route('tickets.messages.destroy', [$ticket, $reply]))->assertForbidden();
        $this->actingAs($this->makeUser())->deleteJson(route('tickets.messages.destroy', [$ticket, $first]))->assertForbidden();
        $this->actingAs($user)->deleteJson(route('tickets.messages.destroy', [$ticket, $first]))->assertOk();

        $this->assertSoftDeleted($first);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);
        $this->assertSame(1, $second->attachments()->count());

        // Lampiran yang berbagi berkas tidak ikut kehilangan berkasnya.
        $second->attachments()->first()->replicate()->fill(['attachable_id' => $reply->id])->save();
        $this->actingAs($user)->deleteJson(route('tickets.messages.destroy', [$ticket, $second]))->assertOk();
        Storage::disk('local')->assertExists($secondPath);
    }

    private function waiting(int $categoryId, string $priority, string $queuedAt): Ticket
    {
        $now = Carbon::now();
        Carbon::setTestNow($queuedAt);
        $ticket = Ticket::create([
            'user_id' => $this->makeUser()->id, 'category_id' => $categoryId, 'subject' => $priority,
            'description' => 'uji', 'status' => TicketStatus::WAITING_ASSIGNMENT, 'priority' => $priority,
            'priority_weight' => config('helpdesk.priority_weights.'.$priority),
        ]);
        Carbon::setTestNow($now);

        return $ticket;
    }

    public function test_queue_is_ordered_by_priority_then_fifo(): void
    {
        $category = $this->makeCategory();
        $low = $this->waiting($category->id, 'low', '2026-11-16 08:50');
        $highLate = $this->waiting($category->id, 'high', '2026-11-16 08:55');
        $urgent = $this->waiting($category->id, 'urgent', '2026-11-16 08:59');
        $medium = $this->waiting($category->id, 'medium', '2026-11-16 08:40');
        $highEarly = $this->waiting($category->id, 'high', '2026-11-16 08:45');

        $this->assertSame(
            [$urgent->id, $highEarly->id, $highLate->id, $medium->id, $low->id],
            Ticket::orderedQueue()->pluck('id')->all(),
        );
    }

    public function test_aging_raises_effective_priority_without_changing_the_original(): void
    {
        $low = $this->waiting($this->makeCategory()->id, 'low', '2026-11-16 09:00');

        foreach (['09:59' => 1, '10:00' => 2, '11:00' => 3, '12:00' => 4, '20:00' => 4] as $time => $weight) {
            Carbon::setTestNow('2026-11-16 '.$time);
            $this->assertSame($weight, $low->effectiveWeight(), $time);
        }
        $this->assertSame('low', $low->fresh()->priority);
        $this->assertSame(1, $low->fresh()->priority_weight);

        config(['helpdesk.aging.max_boost' => 1]);
        $this->assertSame(2, $low->effectiveWeight());
        config(['helpdesk.aging.interval_minutes' => 0]);
        $this->assertSame(1, $low->effectiveWeight());
    }

    public function test_old_low_ticket_is_not_starved_by_new_urgent_tickets(): void
    {
        $category = $this->makeCategory();
        $low = $this->waiting($category->id, 'low', '2026-11-16 06:00');
        $urgent = $this->waiting($category->id, 'urgent', '2026-11-16 08:59');
        $this->makeTechnician($category, ['max_active_tickets' => 1], ready: false);
        $technician = Technician::first();
        $this->giveSchedule($technician);

        app(TicketAssignmentService::class)->retryQueuedTickets();

        $this->assertSame($technician->id, $low->fresh()->assigned_technician_id);
        $this->assertNull($urgent->fresh()->assigned_technician_id);
    }

    public function test_ineligible_high_priority_ticket_waits_without_blocking_others(): void
    {
        $printer = $this->makeCategory();
        $network = $this->makeCategory();
        $urgent = $this->waiting($network->id, 'urgent', '2026-11-16 08:00');
        $low = $this->waiting($printer->id, 'low', '2026-11-16 08:59');
        $this->makeTechnician($printer);

        app(TicketAssignmentService::class)->retryQueuedTickets();

        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $urgent->fresh()->status);
        $this->assertSame(TicketStatus::ASSIGNED, $low->fresh()->status);
    }

    public function test_requeued_ticket_restarts_its_queue_time(): void
    {
        $category = $this->makeCategory();
        $user = $this->makeUser();
        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));
        app(TicketService::class)->cancel($ticket, $user, 'batal');

        Carbon::setTestNow('2026-11-16 13:00');
        app(TicketService::class)->resubmit($ticket->fresh(), $user);

        $this->assertSame('13:00', $ticket->fresh()->queued_at->format('H:i'));
    }

    public function test_shift_hours_come_from_configuration(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category, ready: false);
        $admin = $this->makeUser('admin');
        $ticket = $this->waiting($category->id, 'medium', '2026-11-16 08:00');

        $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'shift' => 'shift1', 'technician_ids' => [$technician->id], 'days' => [1, 2],
        ])->assertSessionHasNoErrors();

        $this->assertSame($technician->id, $ticket->fresh()->assigned_technician_id);
        $schedule = WorkSchedule::first();
        $schedule->update(['start_time' => '00:00', 'end_time' => '00:30']); // kolom lama diabaikan
        $this->assertSame('07:00', $schedule->fresh()->start_time);
        config(['helpdesk.shifts.shift1.start' => '10:00']);
        $this->assertSame('offline', $technician->fresh()->presenceStatus());
        config(['helpdesk.shifts.shift1.start' => '07:00']);

        $this->actingAs($admin)->put(route('admin.schedules.update', [$technician, 'shift1']), ['days' => [3]])
            ->assertSessionHasNoErrors();
        $this->assertSame([3], WorkSchedule::pluck('day_of_week')->all());
        $this->actingAs($admin)->delete(route('admin.schedules.destroy', [$technician, 'shift1']));
        $this->assertSame(0, WorkSchedule::count());
        $this->actingAs($this->makeUser())->post(route('admin.schedules.store'), [])->assertForbidden();
    }

    public function test_exception_can_be_edited_and_immediately_affects_assignment(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $admin = $this->makeUser('admin');
        $payload = ['technician_id' => $technician->id, 'type' => 'leave', 'start_date' => '2026-11-16', 'end_date' => '2026-11-17', 'reason' => 'cuti'];
        $this->actingAs($admin)->post(route('admin.schedules.exceptions.store'), $payload)->assertSessionHasNoErrors();
        $exception = ScheduleException::firstOrFail();
        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));
        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);

        $this->actingAs($admin)->put(route('admin.schedules.exceptions.update', $exception),
            ['start_date' => '2026-11-20', 'end_date' => '2026-11-21', 'reason' => 'dipindah'] + $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame('dipindah', $exception->fresh()->reason);
        $this->assertSame($technician->id, $ticket->fresh()->assigned_technician_id);
        $this->actingAs($this->makeUser())->put(route('admin.schedules.exceptions.update', $exception), $payload)->assertForbidden();
    }

    public function test_conflicting_or_invalid_exceptions_are_rejected(): void
    {
        $technician = $this->makeTechnician($this->makeCategory());
        $this->actingAs($this->makeUser('admin'));
        $base = ['technician_id' => $technician->id, 'start_date' => '2026-11-20', 'end_date' => '2026-11-22'];
        $store = fn (array $data) => $this->post(route('admin.schedules.exceptions.store'), $data + $base);

        $store(['type' => 'leave'])->assertSessionHasNoErrors();
        $store(['type' => 'sick'])->assertSessionHasErrors('start_date');
        $store(['type' => 'break', 'start_time' => '10:00', 'end_time' => '11:00'])->assertSessionHasErrors('start_date');
        $store(['type' => 'holiday', 'start_date' => '2026-12-05', 'end_date' => '2026-12-01'])->assertSessionHasErrors('end_date');
        $store(['type' => 'break', 'start_date' => '2026-12-01', 'end_date' => '2026-12-01'])->assertSessionHasErrors('start_time');
        $later = ['type' => 'break', 'start_date' => '2026-12-01', 'end_date' => '2026-12-01'];
        $store($later + ['start_time' => '10:00', 'end_time' => '11:00'])->assertSessionHasNoErrors();
        $store($later + ['start_time' => '14:00', 'end_time' => '15:00'])->assertSessionHasNoErrors();
        $store($later + ['start_time' => '10:30', 'end_time' => '11:30'])->assertSessionHasErrors('start_date');

        // Menyimpan ulang catatan yang sama tidak dianggap bentrok dengan dirinya sendiri.
        $leave = ScheduleException::where('type', 'leave')->firstOrFail();
        $this->put(route('admin.schedules.exceptions.update', $leave), ['type' => 'leave'] + $base)->assertSessionHasNoErrors();
    }

    public function test_schedule_page_groups_technicians_by_shift(): void
    {
        $technician = $this->makeTechnician($this->makeCategory(), ready: false);
        foreach ([1, 2, 3] as $day) {
            WorkSchedule::create(['technician_id' => $technician->id, 'day_of_week' => $day, 'shift' => 'shift2', 'start_time' => '15:00', 'end_time' => '23:00']);
        }

        $response = $this->actingAs($this->makeUser('admin'))->get(route('admin.schedules.index'))->assertOk()
            ->assertSee('Belum ada teknisi pada Shift 1')->assertSee('Belum ada teknisi pada Shift 3')
            ->assertSee('16/11/2026');

        $this->assertCount(1, $response->viewData('shifts')['shift2']['members']);
        $this->assertSame([1, 2, 3], $response->viewData('shifts')['shift2']['members'][0]['days']);
    }
}
