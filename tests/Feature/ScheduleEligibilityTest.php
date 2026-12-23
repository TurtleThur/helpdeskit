<?php

namespace Tests\Feature;

use App\Models\ScheduleException;
use App\Models\WorkSchedule;
use App\Services\TechnicianEligibilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class ScheduleEligibilityTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_technician_is_on_duty_inside_regular_shift(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-16 10:00:00'));
        $technician = $this->technicianWithShift('08:00:00', '17:00:00');

        $this->assertTrue(app(TechnicianEligibilityService::class)->onDuty($technician));
    }

    public function test_technician_is_not_on_duty_outside_shift(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-16 06:00:00'));
        $technician = $this->technicianWithShift('08:00:00', '17:00:00');

        $this->assertFalse(app(TechnicianEligibilityService::class)->onDuty($technician));
    }

    public function test_overnight_shift_is_detected_after_midnight(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-17 02:00:00'));
        $technician = $this->technicianWithShift('23:00:00', '07:00:00', null, null, Carbon::now()->subDay()->dayOfWeek);

        $this->assertTrue(app(TechnicianEligibilityService::class)->onDuty($technician));
    }

    public function test_overnight_shift_is_not_on_duty_in_the_afternoon(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-17 15:00:00'));
        $technician = $this->technicianWithShift('23:00:00', '07:00:00', null, null, Carbon::now()->subDay()->dayOfWeek);

        $this->assertFalse(app(TechnicianEligibilityService::class)->onDuty($technician));
    }

    public function test_technician_is_unavailable_during_break(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-16 12:30:00'));
        $technician = $this->technicianWithShift('08:00:00', '17:00:00', '12:00:00', '13:00:00');

        $this->assertFalse(app(TechnicianEligibilityService::class)->onDuty($technician));
        $this->assertTrue(app(TechnicianEligibilityService::class)->onBreak($technician));
    }

    public function test_approved_leave_blocks_assignment(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-16 10:00:00'));
        $technician = $this->technicianWithShift('08:00:00', '17:00:00');

        ScheduleException::create([
            'technician_id' => $technician->id,
            'type' => 'leave',
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-16',
            'reason' => 'Cuti tahunan',
        ]);

        $this->assertFalse(app(TechnicianEligibilityService::class)->onDuty($technician->fresh(['schedules', 'exceptions'])));
    }

    public function test_additional_break_exception_blocks_assignment(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-16 10:30:00'));
        $technician = $this->technicianWithShift('08:00:00', '17:00:00');

        ScheduleException::create([
            'technician_id' => $technician->id,
            'type' => 'break',
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-16',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ]);

        $this->assertFalse(app(TechnicianEligibilityService::class)->onDuty($technician->fresh(['schedules', 'exceptions'])));
    }

    private function technicianWithShift(
        string $start,
        string $end,
        ?string $breakStart = null,
        ?string $breakEnd = null,
        ?int $dayOfWeek = null,
    ) {
        $technician = $this->makeTechnician($this->makeCategory());
        $technician->schedules()->delete();

        WorkSchedule::create([
            'technician_id' => $technician->id,
            'day_of_week' => $dayOfWeek ?? Carbon::now()->dayOfWeek,
            'shift' => 'custom',
            'start_time' => $start,
            'end_time' => $end,
            'break_start' => $breakStart,
            'break_end' => $breakEnd,
            'is_active' => true,
        ]);

        return $technician->fresh(['schedules', 'exceptions']);
    }
}
