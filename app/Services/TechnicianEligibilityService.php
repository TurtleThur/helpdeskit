<?php

namespace App\Services;

use App\Models\ScheduleException;
use App\Models\Technician;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class TechnicianEligibilityService
{
    /**
     * Teknisi dianggap bertugas jika: ada jadwal aktif yang mencakup waktu sekarang,
     * tidak sedang cuti/libur/sakit, dan tidak sedang istirahat.
     */
    public function onDuty(Technician $technician, ?CarbonInterface $at = null): bool
    {
        $at = $at ? Carbon::instance($at) : now();
        $technician->loadMissing(['schedules', 'exceptions']);

        $schedule = $this->matchingSchedule($technician, $at);
        if (! $schedule) {
            return false;
        }

        if ($this->hasBlockingException($technician, $at)) {
            return false;
        }

        return ! $this->onBreak($technician, $schedule, $at);
    }

    /** Kapasitas efektif: tidak pernah melebihi batas global (3 tiket aktif). */
    public function capacity(Technician $technician): int
    {
        return min((int) $technician->max_active_tickets, (int) config('helpdesk.max_active_tickets', 3));
    }

    /**
     * Status teknisi sepenuhnya otomatis:
     * unscheduled = belum diberi shift oleh admin,
     * offline = akun dinonaktifkan admin atau di luar jam kerja (termasuk istirahat/cuti),
     * busy    = sudah mencapai kapasitas tiket aktif,
     * ready   = online dan siap menerima tiket.
     */
    public function status(Technician $technician): string
    {
        if (! $technician->user?->is_active) {
            return 'offline';
        }

        $technician->loadMissing('schedules');
        if ($technician->schedules->where('is_active', true)->isEmpty()) {
            return 'unscheduled';
        }

        if (! $this->onDuty($technician)) {
            return 'offline';
        }

        $active = $technician->active_tickets_count ?? $technician->activeTickets()->count();

        return $active >= $this->capacity($technician) ? 'busy' : 'ready';
    }

    public function matchingSchedule(Technician $technician, ?CarbonInterface $at = null): ?WorkSchedule
    {
        $at = $at ? Carbon::instance($at) : now();
        $technician->loadMissing('schedules');

        foreach ($technician->schedules->where('is_active', true) as $schedule) {
            $base = $at->copy()->startOfDay();
            $dayDiff = ((int) $schedule->day_of_week - (int) $at->dayOfWeek + 7) % 7;
            // Jadwal hari ini (diff 0) atau jadwal kemarin yang melewati tengah malam (diff 6).
            if ($dayDiff !== 0 && $dayDiff !== 6) {
                continue;
            }

            $base->addDays($dayDiff === 6 ? -1 : 0);
            $start = $base->copy()->setTimeFromTimeString((string) $schedule->start_time);
            $end = $base->copy()->setTimeFromTimeString((string) $schedule->end_time);
            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();
            }

            if ($at->betweenIncluded($start, $end)) {
                return $schedule;
            }
        }

        return null;
    }

    public function onBreak(Technician $technician, ?WorkSchedule $schedule = null, ?CarbonInterface $at = null): bool
    {
        $at = $at ? Carbon::instance($at) : now();
        $schedule ??= $this->matchingSchedule($technician, $at);

        if ($schedule?->break_start && $schedule?->break_end) {
            $start = $at->copy()->setTimeFromTimeString((string) $schedule->break_start);
            $end = $at->copy()->setTimeFromTimeString((string) $schedule->break_end);
            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();
            }
            if ($at->betweenIncluded($start, $end)) {
                return true;
            }
        }

        $breaks = $this->exceptionsOn($technician, $at)->where('type', 'break');

        foreach ($breaks as $break) {
            if (! $break->start_time || ! $break->end_time) {
                return true;
            }
            $start = $at->copy()->setTimeFromTimeString((string) $break->start_time);
            $end = $at->copy()->setTimeFromTimeString((string) $break->end_time);
            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();
            }
            if ($at->betweenIncluded($start, $end)) {
                return true;
            }
        }

        return false;
    }

    public function hasBlockingException(Technician $technician, ?CarbonInterface $at = null): bool
    {
        $at = $at ? Carbon::instance($at) : now();

        return $this->exceptionsOn($technician, $at)->whereIn('type', ['holiday', 'leave', 'sick'])->isNotEmpty();
    }

    /**
     * Catatan yang berlaku bagi teknisi pada tanggal tersebut, termasuk yang
     * ditujukan untuk seluruh teknisi.
     */
    public function exceptionsOn(Technician $technician, CarbonInterface $at): Collection
    {
        $global = ScheduleException::where('all_technicians', true)
            ->whereDate('start_date', '<=', $at->toDateString())
            ->whereDate('end_date', '>=', $at->toDateString())
            ->get();

        return $technician->exceptions->filter(fn (ScheduleException $e) => $this->dateCovers($e, $at))
            ->concat($global);
    }

    public function dateCovers(ScheduleException $exception, CarbonInterface $at): bool
    {
        return $exception->start_date->toDateString() <= $at->toDateString()
            && $exception->end_date->toDateString() >= $at->toDateString();
    }

    public function scheduleToday(Technician $technician): ?WorkSchedule
    {
        return $this->matchingSchedule($technician, now());
    }
}
