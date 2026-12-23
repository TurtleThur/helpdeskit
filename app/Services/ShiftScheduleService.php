<?php

namespace App\Services;

use App\Models\Technician;
use App\Models\WorkSchedule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Aturan jadwal: satu teknisi hanya boleh berada pada satu shift. */
class ShiftScheduleService
{
    /**
     * Mendaftarkan teknisi yang belum punya shift. Seluruh permintaan ditolak
     * jika salah satu teknisi sudah terdaftar.
     */
    public function register(array $technicianIds, string $shift, array $days): void
    {
        DB::transaction(function () use ($technicianIds, $shift, $days) {
            $errors = [];
            foreach ($this->lock($technicianIds) as $technician) {
                $current = $this->activeShifts($technician);
                if ($current->isEmpty()) {
                    continue;
                }

                $name = $technician->user->name;
                $errors[] = $current->contains($shift)
                    ? "Teknisi {$name} sudah terdaftar pada {$this->label($shift)}."
                    : "Teknisi {$name} sudah terdaftar pada {$current->map($this->label(...))->implode(' dan ')}. Satu teknisi tidak boleh memiliki lebih dari satu shift.";
            }

            if ($errors) {
                throw ValidationException::withMessages(['technician_ids' => $errors]);
            }

            foreach ($technicianIds as $technicianId) {
                $this->saveDays((int) $technicianId, $shift, $days);
            }
        }, 3);
    }

    /** Mengubah hari kerja teknisi pada shift yang sudah dimilikinya. */
    public function changeDays(Technician $technician, string $shift, array $days): void
    {
        DB::transaction(function () use ($technician, $shift, $days) {
            $this->lock([$technician->id]);
            $current = $this->activeShifts($technician);

            if (! $current->contains($shift)) {
                throw ValidationException::withMessages(['days' => 'Teknisi tidak terdaftar pada '.$this->label($shift).'.']);
            }

            $existing = WorkSchedule::where('technician_id', $technician->id)->where('shift', $shift)
                ->where('is_active', true)->pluck('day_of_week');

            // Data lama dengan dua shift hanya boleh dikurangi sampai tersisa satu.
            if ($current->count() > 1 && collect($days)->map(fn ($day) => (int) $day)->diff($existing)->isNotEmpty()) {
                throw ValidationException::withMessages(['days' => 'Teknisi ini masih memiliki lebih dari satu shift. Keluarkan dari salah satu shift sebelum menambah hari.']);
            }

            WorkSchedule::where('technician_id', $technician->id)->where('shift', $shift)
                ->whereNotIn('day_of_week', $days)->delete();
            $this->saveDays($technician->id, $shift, $days);
        }, 3);
    }

    /** Harus menjadi query pertama di dalam transaksi. */
    private function lock(array $technicianIds): Collection
    {
        return Technician::with('user')->whereKey($technicianIds)->orderBy('id')->lockForUpdate()->get();
    }

    private function activeShifts(Technician $technician): Collection
    {
        return WorkSchedule::where('technician_id', $technician->id)->where('is_active', true)
            ->orderBy('shift')->pluck('shift')->unique()->values();
    }

    private function label(string $shift): string
    {
        return config('helpdesk.shifts.'.$shift.'.label') ?? ucfirst($shift);
    }

    private function saveDays(int $technicianId, string $shift, array $days): void
    {
        $definition = config('helpdesk.shifts.'.$shift);

        foreach ($days as $day) {
            // Kolom jam hanya salinan; yang dipakai sistem adalah konfigurasi shift.
            WorkSchedule::updateOrCreate(
                ['technician_id' => $technicianId, 'day_of_week' => (int) $day, 'shift' => $shift],
                ['start_time' => $definition['start'], 'end_time' => $definition['end'], 'is_active' => true],
            );
        }
    }
}
