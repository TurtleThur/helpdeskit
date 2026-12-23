<?php

namespace Tests\Feature;

use App\Models\ScheduleException;
use App\Models\Technician;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\TicketService;
use App\Support\TicketStatus;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class TechnicianShiftRevisionTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-16 09:00:00'); // Senin, Shift 1
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createViaForm(int $categoryId, string $email, array $extra = []): Technician
    {
        $this->actingAs($this->makeUser('admin'))->post(route('admin.technicians.store'), $extra + [
            'name' => 'Baru', 'email' => $email, 'password' => 'password123', 'password_confirmation' => 'password123',
            'max_active_tickets' => 3, 'categories' => [$categoryId], 'is_active' => 1,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        return User::where('email', $email)->firstOrFail()->technician;
    }

    private function register(Technician $technician, string $shift, array $days = [1])
    {
        return $this->actingAs($this->makeUser('admin'))->post(route('admin.schedules.store'),
            ['shift' => $shift, 'technician_ids' => [$technician->id], 'days' => $days]);
    }

    public function test_new_technician_has_no_shift_and_receives_no_ticket(): void
    {
        $category = $this->makeCategory();
        $technician = $this->createViaForm($category->id, 'baru@x.test');

        $this->assertSame(0, $technician->schedules()->count());
        $this->assertSame('unscheduled', $technician->presenceStatus());
        $this->assertSame('Belum Terjadwal', $technician->availabilityLabel());
        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));
        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);
        $this->actingAs($this->makeUser('admin'))->get(route('admin.schedules.index'))->assertSee('Belum terjadwal');

        $this->register($technician, 'shift1')->assertSessionHasNoErrors();
        $this->assertSame($technician->id, $ticket->fresh()->assigned_technician_id);
    }

    public function test_codes_are_generated_sequentially_and_never_reused(): void
    {
        $category = $this->makeCategory();
        $first = $this->createViaForm($category->id, 'a@x.test', ['employee_code' => 'DIISI-ADMIN']);
        $second = $this->createViaForm($category->id, 'b@x.test');
        $this->assertSame(['TK-001', 'TK-002'], [$first->employee_code, $second->employee_code]);

        $second->user->delete();
        $this->assertSame('TK-003', $this->createViaForm($category->id, 'c@x.test')->employee_code);

        // Melompati kode lama yang dimasukkan di luar generator.
        Technician::create(['user_id' => $this->makeUser('technician')->id, 'employee_code' => 'TK-010']);
        $this->assertSame('TK-011', $this->createViaForm($category->id, 'd@x.test')->employee_code);

        // Edit tidak dapat mengubah kode.
        $this->actingAs($this->makeUser('admin'))->put(route('admin.technicians.update', $first), [
            'name' => 'Ubah', 'email' => 'a@x.test', 'max_active_tickets' => 3, 'categories' => [$category->id], 'employee_code' => 'X',
        ])->assertSessionHasNoErrors();
        $this->assertSame('TK-001', $first->fresh()->employee_code);
        $this->actingAs($this->makeUser('admin'))->get(route('admin.technicians.create'))->assertDontSee('name="employee_code"', false);
    }

    public function test_same_or_second_shift_is_rejected_with_a_clear_message(): void
    {
        $technician = $this->makeTechnician($this->makeCategory(), ready: false);
        $technician->user->update(['name' => 'Andi']);
        $this->register($technician, 'shift1', [1, 2])->assertSessionHasNoErrors();

        $this->register($technician, 'shift1', [3])
            ->assertSessionHasErrors(['technician_ids' => 'Teknisi Andi sudah terdaftar pada Shift 1.'])
            ->assertSessionMissing('success');
        $this->register($technician, 'shift2', [3])
            ->assertSessionHasErrors(['technician_ids' => 'Teknisi Andi sudah terdaftar pada Shift 1. Satu teknisi tidak boleh memiliki lebih dari satu shift.']);
        $this->assertSame(2, WorkSchedule::count());

        // Satu yang bermasalah membatalkan seluruh permintaan.
        $other = $this->makeTechnician($this->makeCategory(), ready: false);
        $this->post(route('admin.schedules.store'), ['shift' => 'shift2', 'technician_ids' => [$technician->id, $other->id], 'days' => [1]])
            ->assertSessionHasErrors('technician_ids');
        $this->assertSame(0, $other->schedules()->count());

        // Ubah hari tidak bisa dipakai untuk menyelinap ke shift lain.
        $this->put(route('admin.schedules.update', [$technician, 'shift3']), ['days' => [5]])->assertSessionHasErrors('days');
    }

    public function test_database_rejects_a_second_shift_or_duplicate_row(): void
    {
        $technician = $this->makeTechnician($this->makeCategory(), ready: false);
        $row = ['technician_id' => $technician->id, 'day_of_week' => 1, 'shift' => 'shift1', 'start_time' => '07:00', 'end_time' => '15:00', 'is_active' => true];
        WorkSchedule::create($row);

        foreach ([$row, ['day_of_week' => 2, 'shift' => 'shift2'] + $row] as $invalid) {
            try {
                WorkSchedule::create($invalid);
                $this->fail('Database seharusnya menolak.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('satu shift', $e->getMessage());
            }
        }
        $inactive = WorkSchedule::create(['shift' => 'shift2', 'is_active' => false] + $row);
        $this->expectException(QueryException::class);
        $inactive->update(['is_active' => true]);
    }

    public function test_holiday_for_all_technicians_is_one_row_and_can_be_edited_and_deleted(): void
    {
        $category = $this->makeCategory();
        $first = $this->makeTechnician($category);
        $second = $this->makeTechnician($category);
        $admin = $this->makeUser('admin');
        $payload = ['technician_id' => 'all', 'type' => 'holiday', 'start_date' => '2026-11-16', 'end_date' => '2026-11-17', 'reason' => 'Libur nasional'];

        $this->actingAs($admin)->post(route('admin.schedules.exceptions.store'), $payload)->assertSessionHasNoErrors();
        $holiday = ScheduleException::sole();
        $this->assertTrue($holiday->all_technicians);
        $this->assertNull($holiday->technician_id);
        $this->assertSame(['offline', 'offline'], [$first->fresh()->presenceStatus(), $second->fresh()->presenceStatus()]);
        // Teknisi yang ditambahkan belakangan juga terkena.
        $late = $this->makeTechnician($category);
        $this->assertSame('offline', $late->presenceStatus());
        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));
        $this->assertSame(TicketStatus::WAITING_ASSIGNMENT, $ticket->status);
        $this->actingAs($admin)->get(route('admin.schedules.index'))->assertSee('Semua Teknisi');

        // Cuti perorangan boleh bertumpuk, libur massal ganda tidak.
        $this->post(route('admin.schedules.exceptions.store'), ['technician_id' => $first->id, 'type' => 'leave'] + $payload)->assertSessionHasNoErrors();
        $this->post(route('admin.schedules.exceptions.store'), $payload)->assertSessionHasErrors('start_date');

        $this->put(route('admin.schedules.exceptions.update', $holiday), ['start_date' => '2026-11-20', 'end_date' => '2026-11-20'] + $payload)
            ->assertSessionHasNoErrors();
        // Setelah libur dipindah, tiket antrean ditugaskan ke teknisi yang tidak cuti.
        $this->assertContains($ticket->fresh()->assigned_technician_id, [$second->id, $late->id]);
    }

    public function test_deleting_a_holiday_for_all_restores_availability(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category);
        $this->actingAs($this->makeUser('admin'))->post(route('admin.schedules.exceptions.store'),
            ['technician_id' => 'all', 'type' => 'holiday', 'start_date' => '2026-11-16', 'end_date' => '2026-11-16'])->assertSessionHasNoErrors();
        $ticket = app(TicketService::class)->create($this->makeUser(), $this->ticketPayload($category));

        $this->delete(route('admin.schedules.exceptions.destroy', ScheduleException::sole()));

        $this->assertSame($technician->id, $ticket->fresh()->assigned_technician_id);
    }

    public function test_holiday_for_one_technician_only_affects_that_technician(): void
    {
        $category = $this->makeCategory();
        $first = $this->makeTechnician($category);
        $second = $this->makeTechnician($category);

        $this->actingAs($this->makeUser('admin'))->post(route('admin.schedules.exceptions.store'),
            ['technician_id' => $first->id, 'type' => 'holiday', 'start_date' => '2026-11-16', 'end_date' => '2026-11-16'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['offline', 'ready'], [$first->fresh()->presenceStatus(), $second->fresh()->presenceStatus()]);
    }
}
