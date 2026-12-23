<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('queued_at')->nullable()->index();
        });
        // Tiket yang sedang antre: waktu masuk antrean = perubahan status terakhir.
        DB::table('tickets')->where('status', 'waiting_assignment')
            ->update(['queued_at' => DB::raw('COALESCE(last_status_change_at, created_at)')]);

        Schema::table('work_schedules', function (Blueprint $table) {
            // Nilai shift lama disimpan; kolom jam lama juga tidak dihapus.
            $table->string('legacy_shift', 20)->nullable();
        });

        $byName = ['pagi' => 'shift1', 'siang' => 'shift2', 'malam' => 'shift3'];
        foreach (DB::table('work_schedules')->orderBy('id')->get() as $row) {
            if (str_starts_with($row->shift, 'shift')) {
                continue;
            }
            DB::table('work_schedules')->where('id', $row->id)->update([
                'legacy_shift' => $row->shift,
                'shift' => $byName[$row->shift] ?? $this->closestShift($row->start_time, $row->end_time),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('work_schedules')->whereNotNull('legacy_shift')->update(['shift' => DB::raw('legacy_shift')]);
        Schema::table('work_schedules', fn (Blueprint $table) => $table->dropColumn('legacy_shift'));
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['queued_at']);
            $table->dropColumn('queued_at');
        });
    }

    /** Jadwal custom dipetakan ke shift dengan irisan jam terbanyak. */
    private function closestShift(string $start, string $end): string
    {
        $minutes = function (string $from, string $to): array {
            [$a, $b] = array_map(fn ($t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2), [$from, $to]);
            $b = $b <= $a ? $b + 1440 : $b;

            return array_map(fn ($m) => $m % 1440, range($a, $b - 1));
        };
        $old = $minutes($start, $end);

        return collect(config('helpdesk.shifts'))
            ->map(fn (array $shift) => count(array_intersect($old, $minutes($shift['start'], $shift['end']))))
            ->sortDesc()->keys()->first();
    }
};
