<?php

namespace Tests\Feature;

use App\Models\HelpdeskNotification;
use App\Models\Technician;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\AssignmentStatus;
use App\Support\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class TicketCompletionTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    public function test_technician_submission_waits_for_user_confirmation(): void
    {
        [$ticket, $technician] = $this->ticketHandledByTechnician();

        $this->actingAs($technician->user)
            ->post(route('technician.tickets.resolve', $ticket), ['note' => 'Kabel jaringan diganti dan koneksi diuji normal.'])
            ->assertRedirect();

        $ticket->refresh();

        $this->assertSame(TicketStatus::WAITING_USER_CONFIRMATION, $ticket->status);
        $this->assertNull($ticket->resolved_at);
        $this->assertNull($ticket->user_confirmed_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $ticket->user_id,
            'ticket_id' => $ticket->id,
            'type' => 'ticket_awaiting_confirmation',
        ]);
    }

    public function test_user_confirmation_marks_ticket_resolved_and_completes_assignment(): void
    {
        [$ticket, $technician] = $this->ticketHandledByTechnician();
        app(TicketService::class)->submitForConfirmation($ticket, $technician->user, 'Perangkat sudah normal.');

        $this->actingAs($ticket->user)
            ->post(route('user.tickets.confirm', $ticket))
            ->assertRedirect();

        $ticket->refresh();

        $this->assertSame(TicketStatus::RESOLVED, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNotNull($ticket->user_confirmed_at);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $technician->id,
            'status' => AssignmentStatus::COMPLETED,
            'active_ticket_id' => null,
        ]);
    }

    public function test_user_dispute_returns_ticket_to_in_progress_for_the_same_technician(): void
    {
        [$ticket, $technician] = $this->ticketHandledByTechnician();
        app(TicketService::class)->submitForConfirmation($ticket, $technician->user, 'Sudah diganti kabel.');

        $this->actingAs($ticket->user)
            ->post(route('user.tickets.dispute', $ticket), ['note' => 'Koneksi masih putus saat login.'])
            ->assertRedirect();

        $ticket->refresh();

        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->status);
        $this->assertSame($technician->id, $ticket->assigned_technician_id);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $technician->id,
            'status' => AssignmentStatus::ACCEPTED,
        ]);
    }

    public function test_only_the_ticket_owner_can_confirm_resolution(): void
    {
        [$ticket, $technician] = $this->ticketHandledByTechnician();
        app(TicketService::class)->submitForConfirmation($ticket, $technician->user, 'Perangkat sudah normal.');

        $otherUser = $this->makeUser();

        $this->actingAs($otherUser)
            ->post(route('user.tickets.confirm', $ticket))
            ->assertForbidden();

        $this->assertSame(TicketStatus::WAITING_USER_CONFIRMATION, $ticket->fresh()->status);
    }

    public function test_resolved_ticket_is_closed_automatically_after_twenty_four_hours(): void
    {
        [$oldTicket, $technician] = $this->ticketHandledByTechnician();
        app(TicketService::class)->submitForConfirmation($oldTicket, $technician->user, 'Perangkat sudah normal.');
        app(TicketService::class)->confirmResolution($oldTicket, $oldTicket->user);

        $this->travel(25)->hours();

        [$recentTicket, $recentTechnician] = $this->ticketHandledByTechnician();
        app(TicketService::class)->submitForConfirmation($recentTicket, $recentTechnician->user, 'Perangkat sudah normal.');
        app(TicketService::class)->confirmResolution($recentTicket, $recentTicket->user);

        $closed = app(TicketService::class)->autoCloseResolved();

        $this->assertSame(1, $closed);
        $this->assertSame(TicketStatus::CLOSED, $oldTicket->fresh()->status);
        $this->assertNotNull($oldTicket->fresh()->closed_at);
        $this->assertSame(TicketStatus::RESOLVED, $recentTicket->fresh()->status);
        $this->assertNull($recentTicket->fresh()->closed_at);

        $this->assertTrue(
            HelpdeskNotification::where('ticket_id', $oldTicket->id)
                ->where('type', 'ticket_closed')
                ->exists()
        );
    }

    public function test_user_can_resubmit_a_cancelled_ticket_without_creating_a_new_one(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $user = $this->makeUser();
        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));

        app(TicketService::class)->cancel($ticket, $user, 'Salah memilih kategori.');
        $this->assertSame(TicketStatus::CANCELLED, $ticket->fresh()->status);

        $this->actingAs($user)
            ->post(route('user.tickets.resubmit', $ticket))
            ->assertRedirect();

        $ticket->refresh();

        $this->assertSame(TicketStatus::ASSIGNED, $ticket->status);
        $this->assertSame($technician->id, $ticket->assigned_technician_id);
        $this->assertNull($ticket->cancelled_at);
        $this->assertNull($ticket->cancel_reason);
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'to_status' => TicketStatus::WAITING_ASSIGNMENT,
        ]);
    }

    public function test_other_user_cannot_resubmit_someone_elses_cancelled_ticket(): void
    {
        $category = $this->makeCategory();
        $this->makeTechnician($category);
        $owner = $this->makeUser();
        $ticket = app(TicketService::class)->create($owner, $this->ticketPayload($category));

        app(TicketService::class)->cancel($ticket, $owner, 'Dibatalkan pemilik.');

        $this->actingAs($this->makeUser())
            ->post(route('user.tickets.resubmit', $ticket))
            ->assertForbidden();

        $this->assertSame(TicketStatus::CANCELLED, $ticket->fresh()->status);
    }

    /**
     * @return array{0: Ticket, 1: Technician}
     */
    private function ticketHandledByTechnician(): array
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));

        return [$ticket->refresh(), $technician];
    }
}
