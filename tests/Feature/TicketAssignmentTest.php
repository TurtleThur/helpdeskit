<?php

namespace Tests\Feature;

use App\Models\HelpdeskNotification;
use App\Models\Ticket;
use App\Services\TicketAssignmentService;
use App\Services\TicketService;
use App\Support\AssignmentStatus;
use App\Support\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class TicketAssignmentTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    public function test_ticket_is_automatically_assigned_to_an_eligible_technician(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $user = $this->makeUser();

        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));

        $this->assertSame(TicketStatus::ASSIGNED, $ticket->status);
        $this->assertSame($technician->id, $ticket->assigned_technician_id);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $technician->id,
            'status' => AssignmentStatus::ACCEPTED,
            'method' => 'auto',
            'active_ticket_id' => $ticket->id,
        ]);
    }

    public function test_technician_offline_or_not_ready_is_not_assigned(): void
    {
        $category = $this->makeCategory();
        $this->makeTechnician($category, [], ready: false, online: true);
        $this->makeTechnician($category, [], ready: true, online: false);
        $user = $this->makeUser();

        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));

        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);
        $this->assertNull($ticket->assigned_technician_id);
        $this->assertDatabaseCount('ticket_assignments', 0);
    }

    public function test_technician_outside_working_hours_is_not_assigned(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $technician->schedules()
            ->where('day_of_week', now()->dayOfWeek)
            ->update(['is_active' => false]);

        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));

        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);
        $this->assertNull($ticket->assigned_technician_id);
    }

    public function test_queued_ticket_is_assigned_when_matching_technician_comes_online(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category, [], ready: false, online: false);

        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));

        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);
        $this->assertNull($ticket->assigned_technician_id);

        $this->giveSchedule($technician);

        $this->actingAs($this->makeUser('admin'))
            ->get(route('notifications.feed'))
            ->assertOk();

        $ticket->refresh();

        $this->assertSame($technician->id, $ticket->assigned_technician_id);
        $this->assertSame(TicketStatus::ASSIGNED, $ticket->status);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $technician->id,
            'status' => AssignmentStatus::ACCEPTED,
        ]);
    }

    public function test_technician_skill_must_match_ticket_category(): void
    {
        $network = $this->makeCategory(['name' => 'Jaringan Uji']);
        $printer = $this->makeCategory(['name' => 'Printer Uji']);
        $this->makeTechnician($printer);

        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($network));

        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);
    }

    public function test_technician_at_capacity_is_skipped(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category, ['max_active_tickets' => 1]);
        $user = $this->makeUser();

        $this->createActiveTicket($user, $category, $technician);

        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));

        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);
        $this->assertNull($ticket->assigned_technician_id);
    }

    public function test_ticket_is_queued_and_admin_notified_when_no_technician_available(): void
    {
        $category = $this->makeCategory();
        $admin = $this->makeUser('admin');
        $user = $this->makeUser();

        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));

        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);
        $this->assertTrue(
            HelpdeskNotification::where('user_id', $admin->id)
                ->where('type', 'ticket_waiting')
                ->where('ticket_id', $ticket->id)
                ->exists()
        );
    }

    public function test_technician_with_fewest_cumulative_assignments_is_preferred(): void
    {
        $category = $this->makeCategory();
        $veteran = $this->makeTechnician($category);
        $user = $this->makeUser();

        // Dua tiket selesai: beban aktif nol tetapi penugasan kumulatif dua.
        foreach (range(1, 2) as $i) {
            $done = app(TicketService::class)->create($user, $this->ticketPayload($category));
            app(TicketService::class)->changeStatus($done, TicketStatus::RESOLVED, $user);
        }
        $newcomer = $this->makeTechnician($category);

        $ticket = app(TicketService::class)->create($user, $this->ticketPayload($category));

        $this->assertSame($newcomer->id, $ticket->assigned_technician_id);
        $this->assertNotSame($veteran->id, $ticket->assigned_technician_id);
    }

    public function test_equal_cumulative_assignments_are_broken_randomly(): void
    {
        $category = $this->makeCategory();
        $this->makeTechnician($category);
        $this->makeTechnician($category);
        $ticket = Ticket::create([
            'user_id' => $this->makeUser()->id, 'category_id' => $category->id,
            'subject' => 'Acak', 'description' => 'Uji pemilihan acak.', 'status' => TicketStatus::WAITING_ASSIGNMENT,
        ]);

        $picked = collect(range(1, 40))
            ->map(fn () => app(TicketAssignmentService::class)->candidates($ticket)->first()->id)
            ->unique();

        $this->assertCount(2, $picked);
    }

    public function test_tickets_are_distributed_in_rotation_across_available_technicians(): void
    {
        $category = $this->makeCategory();
        $technicians = collect([
            $this->makeTechnician($category),
            $this->makeTechnician($category),
            $this->makeTechnician($category),
        ]);

        $assignedIds = collect(range(1, 3))->map(function () use ($category) {
            return app(TicketService::class)
                ->create($this->makeUser(), $this->ticketPayload($category))
                ->assigned_technician_id;
        });

        $this->assertCount(3, $assignedIds->unique());
        $this->assertEqualsCanonicalizing($technicians->pluck('id')->all(), $assignedIds->all());
    }

    public function test_ticket_is_routed_to_a_technician_with_the_matching_category_skill(): void
    {
        $network = $this->makeCategory(['name' => 'Jaringan Kantor']);
        $printer = $this->makeCategory(['name' => 'Printer Kantor']);
        $networkTechnician = $this->makeTechnician($network);
        $printerTechnician = $this->makeTechnician($printer);

        $networkTicket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($network));
        $printerTicket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($printer, [
            'subject' => 'Printer tidak bisa mencetak',
            'description' => 'Printer antre tetapi tidak mengeluarkan dokumen.',
        ]));

        $this->assertSame($networkTechnician->id, $networkTicket->assigned_technician_id);
        $this->assertSame($printerTechnician->id, $printerTicket->assigned_technician_id);
    }

    public function test_admin_can_reassign_a_ticket_with_an_active_assignment(): void
    {
        $category = $this->makeCategory();
        $first = $this->makeTechnician($category);
        $second = $this->makeTechnician($category);
        $admin = $this->makeUser('admin');
        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));
        $original = $ticket->fresh()->activeAssignment;

        $this->actingAs($admin)
            ->post(route('admin.tickets.assign', $ticket), ['technician_id' => $second->id])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame($second->id, $ticket->assigned_technician_id);
        $this->assertDatabaseHas('ticket_assignments', [
            'id' => $original->id,
            'status' => AssignmentStatus::CANCELLED,
            'active_ticket_id' => null,
        ]);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $second->id,
            'status' => AssignmentStatus::ACCEPTED,
            'method' => 'manual',
            'active_ticket_id' => $ticket->id,
        ]);
    }

    public function test_queued_tickets_are_ordered_by_priority_and_dispatched_when_capacity_opens(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category, ['max_active_tickets' => 1]);
        $owner = $this->makeUser();

        $blocking = $this->createActiveTicket($owner, $category, $technician);

        $low = app(TicketService::class)->create($owner, $this->ticketPayload($category, [
            'priority' => 'low',
            'subject' => 'Antrean prioritas rendah',
        ]));
        $urgent = app(TicketService::class)->create($owner, $this->ticketPayload($category, [
            'priority' => 'urgent',
            'subject' => 'Antrean prioritas urgent',
        ]));

        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $low->status);
        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $urgent->status);
        $this->assertSame(1, $urgent->fresh()->queuePosition());
        $this->assertSame(2, $low->fresh()->queuePosition());

        app(TicketService::class)->cancel($blocking, $owner, 'Membebaskan kapasitas teknisi.');

        $this->assertSame($technician->id, $urgent->fresh()->assigned_technician_id);
        $this->assertSame(TicketStatus::ASSIGNED, $urgent->fresh()->status);
        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $low->fresh()->status);
        $this->assertSame(1, $low->fresh()->queuePosition());
    }

    private function createActiveTicket($user, $category, $technician): Ticket
    {
        return Ticket::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'assigned_technician_id' => $technician->id,
            'subject' => 'Tiket aktif sebelumnya',
            'description' => 'Tiket aktif untuk mengisi kapasitas teknisi.',
            'priority' => 'medium',
            'priority_weight' => 2,
            'status' => TicketStatus::IN_PROGRESS,
        ]);
    }
}
