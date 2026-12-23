<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Trigger menolak jadwal aktif baru yang (a) berbeda shift dengan jadwal aktif
 * teknisi tersebut atau (b) menduplikasi hari yang sama. Baris lama tidak diperiksa
 * ulang, sehingga data yang sudah tersimpan tidak berubah.
 */
return new class extends Migration
{
    private const MESSAGE = 'Satu teknisi hanya boleh memiliki satu shift tanpa jadwal ganda.';

    public function up(): void
    {
        $changed = [
            'insert' => null,
            'update' => ['is_active', 'shift', 'day_of_week', 'technician_id'],
        ];

        foreach ($changed as $event => $columns) {
            $name = 'work_schedules_one_shift_'.$event;
            $when = $columns
                ? ' AND ('.implode(' OR ', array_map(fn ($c) => "OLD.{$c} <> NEW.{$c}", $columns)).')'
                : '';
            $self = $columns ? ' AND id <> OLD.id' : '';
            $conflict = 'technician_id = NEW.technician_id AND is_active = 1'
                .' AND (shift <> NEW.shift OR day_of_week = NEW.day_of_week)'.$self;

            if (DB::getDriverName() === 'sqlite') {
                DB::unprepared("CREATE TRIGGER {$name} BEFORE ".strtoupper($event).' ON work_schedules
                    WHEN NEW.is_active = 1'.$when."
                        AND EXISTS (SELECT 1 FROM work_schedules WHERE {$conflict})
                    BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END");

                continue;
            }

            // Kunci baris teknisi lebih dulu agar dua INSERT bersamaan diperiksa bergantian.
            // Tabel work_schedules sendiri tidak boleh dikunci dari trigger-nya (MySQL error 1442).
            DB::unprepared("CREATE TRIGGER {$name} BEFORE ".strtoupper($event).' ON work_schedules FOR EACH ROW
                BEGIN
                    DECLARE found BIGINT DEFAULT 0;
                    IF NEW.is_active = 1'.$when." THEN
                        SELECT id INTO found FROM technicians WHERE id = NEW.technician_id FOR UPDATE;
                        SELECT COUNT(*) INTO found FROM work_schedules WHERE {$conflict};
                        IF found > 0 THEN
                            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '".self::MESSAGE."';
                        END IF;
                    END IF;
                END");
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS work_schedules_one_shift_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS work_schedules_one_shift_update');
    }
};
