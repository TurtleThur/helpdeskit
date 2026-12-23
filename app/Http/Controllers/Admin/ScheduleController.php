<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduleException;
use App\Models\Technician;
use App\Models\WorkSchedule;
use App\Services\AuditLogger;
use App\Services\ShiftScheduleService;
use App\Services\TechnicianEligibilityService;
use App\Services\TicketAssignmentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /** Urutan tampil hari: Senin lebih dulu. */
    private const DAY_ORDER = [1, 2, 3, 4, 5, 6, 0];

    public function __construct(
        private TechnicianEligibilityService $eligibility,
        private TicketAssignmentService $assignmentService,
        private ShiftScheduleService $shiftSchedules,
    ) {}

    public function index(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $request->filled('date') ? Carbon::parse($request->query('date'))->startOfDay() : today();

        $technicians = Technician::with(['user', 'schedules', 'exceptions'])
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sortBy(fn (Technician $t) => $t->user->name)
            ->values();
        $selectedTechnician = $request->filled('technician') ? $technicians->firstWhere('id', $request->integer('technician')) : null;
        $shown = $selectedTechnician ? collect([$selectedTechnician]) : $technicians;

        $registered = $technicians->mapWithKeys(fn (Technician $t) => [
            $t->id => $t->schedules->where('is_active', true)->pluck('shift')->unique()->sort()
                ->map(fn (string $key) => config('helpdesk.shifts.'.$key.'.label') ?? $key)->values(),
        ]);

        $shifts = collect(config('helpdesk.shifts'))->map(fn (array $shift, string $key) => $shift + [
            'members' => $this->members($shown, $key, $date),
        ]);

        return view('admin.schedules.index', [
            'technicians' => $technicians,
            'selectedTechnician' => $selectedTechnician,
            'shifts' => $shifts,
            'registered' => $registered,
            'unscheduled' => $shown->filter(fn (Technician $t) => $registered[$t->id]->isEmpty()),
            'multiShift' => $shown->filter(fn (Technician $t) => $registered[$t->id]->count() > 1),
            'date' => $date,
            'days' => collect(self::DAY_ORDER)->mapWithKeys(fn (int $day) => [$day => WorkSchedule::DAYS[$day]]),
            'exceptions' => ScheduleException::with(['technician.user'])->orderByDesc('start_date')->orderByDesc('id')->get(),
        ]);
    }

    /** Satu baris per teknisi dalam satu shift, beserta keterangannya pada tanggal terpilih. */
    private function members(Collection $technicians, string $shift, Carbon $date): Collection
    {
        return $technicians->map(function (Technician $technician) use ($shift, $date) {
            $schedules = $technician->schedules->where('shift', $shift)->where('is_active', true);
            if ($schedules->isEmpty()) {
                return null;
            }

            $days = $schedules->pluck('day_of_week')->unique()->all();
            [$state, $badge] = $this->state($technician, $shift, $date, in_array($date->dayOfWeek, $days, true));

            return ['technician' => $technician, 'days' => $days, 'state' => $state, 'badge' => $badge];
        })->filter()->values();
    }

    private function state(Technician $technician, string $shift, Carbon $date, bool $scheduled): array
    {
        $covering = $this->eligibility->exceptionsOn($technician, $date);
        $blocking = $covering->first(fn (ScheduleException $e) => $e->type !== 'break');
        if ($blocking) {
            return [$blocking->typeLabel(), 'warning'];
        }

        // Shift malam setelah tengah malam masih milik jadwal hari sebelumnya.
        if ($date->isToday() && $this->eligibility->matchingSchedule($technician)?->shift === $shift) {
            $status = $technician->presenceStatus();
            if ($status === 'offline' && $this->eligibility->onBreak($technician)) {
                return ['Istirahat', 'secondary'];
            }

            return [$technician->availabilityLabel(), ['ready' => 'success', 'busy' => 'danger'][$status] ?? 'secondary'];
        }

        if (! $scheduled) {
            return ['Tidak dijadwalkan', 'secondary'];
        }

        return $covering->isNotEmpty() ? ['Ada istirahat khusus', 'info'] : ['Dijadwalkan', 'primary'];
    }

    /** Menambahkan beberapa teknisi ke satu shift pada hari-hari terpilih. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shift' => ['required', Rule::in(array_keys(config('helpdesk.shifts')))],
            'technician_ids' => ['required', 'array', 'min:1'],
            'technician_ids.*' => ['integer', 'distinct', 'exists:technicians,id'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'distinct', 'between:0,6'],
        ]);

        $this->shiftSchedules->register($data['technician_ids'], $data['shift'], $data['days']);

        AuditLogger::log('schedule.created', 'Mengatur teknisi pada '.config('helpdesk.shifts.'.$data['shift'].'.label').'.', null, $data);

        return $this->done('Teknisi berhasil ditambahkan ke shift.');
    }

    /** Mengganti hari kerja seorang teknisi pada satu shift. */
    public function update(Request $request, Technician $technician, string $shift): RedirectResponse
    {
        abort_unless(array_key_exists($shift, config('helpdesk.shifts')), 404);
        $data = $request->validate([
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'distinct', 'between:0,6'],
        ]);

        $this->shiftSchedules->changeDays($technician, $shift, $data['days']);

        AuditLogger::log('schedule.updated', 'Memperbarui hari shift teknisi.', $technician, $data + ['shift' => $shift]);

        return $this->done('Jadwal shift berhasil diperbarui.');
    }

    public function destroy(Technician $technician, string $shift): RedirectResponse
    {
        abort_unless(array_key_exists($shift, config('helpdesk.shifts')), 404);
        WorkSchedule::where('technician_id', $technician->id)->where('shift', $shift)->delete();
        AuditLogger::log('schedule.deleted', 'Mengeluarkan teknisi dari shift.', $technician, ['shift' => $shift]);

        return $this->done('Teknisi dikeluarkan dari shift.');
    }

    public function storeException(Request $request): RedirectResponse
    {
        $data = $this->validatedException($request);
        $exception = ScheduleException::create($data + ['created_by' => auth()->id()]);
        AuditLogger::log('schedule.exception', 'Menambah '.$exception->typeLabel().' teknisi.', $exception);

        return $this->done('Hari libur/cuti/istirahat berhasil dicatat.');
    }

    public function updateException(Request $request, ScheduleException $exception): RedirectResponse
    {
        $data = $this->validatedException($request, $exception);
        $before = $exception->only(array_keys($data));
        $exception->update($data);
        AuditLogger::log('schedule.exception_updated', 'Memperbarui '.$exception->typeLabel().' teknisi.', $exception, ['sebelum' => $before, 'sesudah' => $data]);

        return $this->done('Catatan berhasil diperbarui.');
    }

    public function destroyException(ScheduleException $exception): RedirectResponse
    {
        AuditLogger::log('schedule.exception_deleted', 'Menghapus pengecualian jadwal.', $exception);
        $exception->delete();

        return $this->done('Pengecualian jadwal dihapus.');
    }

    /** Perubahan jadwal langsung memengaruhi ketersediaan, jadi antrean dicoba lagi. */
    private function done(string $message): RedirectResponse
    {
        $this->assignmentService->retryQueuedTickets();

        return redirect()->route('admin.schedules.index')->with('success', $message);
    }

    private function validatedException(Request $request, ?ScheduleException $current = null): array
    {
        $data = $request->validate([
            'technician_id' => ['required', $request->input('technician_id') === 'all' ? 'in:all' : 'exists:technicians,id'],
            'type' => ['required', Rule::in(array_keys(ScheduleException::TYPES))],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'required_if:type,break', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:type,break', 'required_with:start_time', 'date_format:H:i', 'different:start_time'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        // Jam hanya relevan untuk istirahat; cuti/libur/sakit berlaku sehari penuh.
        if ($data['type'] !== 'break') {
            $data['start_time'] = $data['end_time'] = null;
        }

        $data['all_technicians'] = $data['technician_id'] === 'all';
        if ($data['all_technicians']) {
            $data['technician_id'] = null;
        }

        // Bentrok hanya diperiksa dalam cakupan yang sama: libur massal boleh
        // bertumpuk dengan cuti perorangan.
        $conflict = ScheduleException::query()
            ->where('all_technicians', $data['all_technicians'])
            ->where('technician_id', $data['technician_id'])
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->get()
            ->first(fn (ScheduleException $other) => $data['type'] !== 'break' || $other->type !== 'break'
                || ! $other->start_time
                || $this->overlaps($data['start_time'], $data['end_time'], $other->start_time, $other->end_time));

        if ($conflict) {
            throw ValidationException::withMessages(['start_date' => 'Bertentangan dengan catatan '.$conflict->typeLabel().' untuk '.$conflict->targetName().' ('
                .$conflict->start_date->format('d/m/Y').' – '.$conflict->end_date->format('d/m/Y').').']);
        }

        return $data;
    }

    private function overlaps(string $startA, string $endA, string $startB, string $endB): bool
    {
        $range = function (string $start, string $end): array {
            [$from, $to] = array_map(fn (string $t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2), [$start, $end]);

            return [$from, $to <= $from ? $to + 1440 : $to];
        };
        [$a1, $a2] = $range($startA, $endA);
        [$b1, $b2] = $range($startB, $endB);

        return $a1 < $b2 && $b1 < $a2;
    }
}
