<?php

namespace Tests\Feature;

use App\Models\Technician;
use App\Services\ChatbotService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('user.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_role_middleware_blocks_cross_role_access(): void
    {
        $user = $this->makeUser();
        $technicianUser = $this->makeUser('technician');

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('technician.dashboard'))->assertForbidden();
        $this->actingAs($technicianUser)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($technicianUser)->get(route('user.dashboard'))->assertForbidden();
    }

    public function test_user_cannot_view_or_chat_on_another_users_ticket(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $owner = $this->makeUser();
        $intruder = $this->makeUser();

        $ticket = app(TicketService::class)->create($owner, $this->ticketPayload($category));
        $this->assertSame($technician->id, $ticket->assigned_technician_id);

        $this->actingAs($intruder)->get(route('user.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($intruder)
            ->postJson(route('tickets.messages.store', $ticket), ['body' => 'Halo, saya menyusup'])
            ->assertForbidden();
        $this->actingAs($intruder)
            ->getJson(route('tickets.messages', $ticket))
            ->assertForbidden();
    }

    public function test_owner_can_view_ticket_and_send_chat_message(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $owner = $this->makeUser();

        $ticket = app(TicketService::class)->create($owner, $this->ticketPayload($category));

        $this->actingAs($owner)->get(route('user.tickets.show', $ticket))->assertOk();
        $this->actingAs($owner)
            ->postJson(route('tickets.messages.store', $ticket), ['body' => 'Apakah sudah dicek?'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => $ticket->id,
            'sender_id' => $owner->id,
            'body' => 'Apakah sudah dicek?',
        ]);
    }

    public function test_technician_cannot_view_a_ticket_assigned_to_someone_else(): void
    {
        $category = $this->makeCategory();
        $assigned = $this->makeTechnician($category);
        $otherUser = $this->makeUser('technician');
        Technician::create([
            'user_id' => $otherUser->id,
            'employee_code' => 'TK-OTHER',
            'max_active_tickets' => 3,
            'availability' => 'offline',
        ]);

        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));
        $this->assertSame($assigned->id, $ticket->assigned_technician_id);

        $this->actingAs($otherUser)->get(route('technician.tickets.show', $ticket))->assertForbidden();
    }

    public function test_user_cannot_open_another_users_chatbot_session(): void
    {
        $this->makeCategory(['name' => 'Akun & Login']);
        $owner = $this->makeUser();
        $intruder = $this->makeUser();
        $session = app(ChatbotService::class)->startSession($owner);

        $this->actingAs($intruder)->get(route('user.chatbot.show', $session))->assertForbidden();
    }

    public function test_audit_log_page_is_admin_only(): void
    {
        $this->actingAs($this->makeUser())->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get(route('admin.audit.index'))->assertOk();
    }
}
