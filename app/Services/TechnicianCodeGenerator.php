<?php

namespace App\Services;

use App\Models\Technician;
use Illuminate\Support\Facades\DB;

class TechnicianCodeGenerator
{
    /**
     * Kode TK-001, TK-002, ... Baris urutan dikunci sampai transaksi selesai,
     * sehingga pembuatan akun bersamaan tidak mendapat nomor yang sama.
     * Nomor teknisi yang dihapus tidak dipakai lagi.
     */
    public function next(): string
    {
        return DB::transaction(function () {
            $sequence = DB::table('code_sequences')->where('name', 'technician');
            // UPDATE dijalankan paling awal: inilah yang mengunci baris.
            (clone $sequence)->increment('last_number');
            $number = (int) (clone $sequence)->value('last_number');

            // Lewati nomor yang sudah terpakai oleh data lama, impor, atau seeder.
            $used = (int) Technician::query()->pluck('employee_code')
                ->map(fn (string $code) => preg_match('/^TK-(\d+)$/', $code, $m) ? (int) $m[1] : 0)
                ->max();
            if ($used >= $number) {
                $number = $used + 1;
                (clone $sequence)->update(['last_number' => $number]);
            }

            return 'TK-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
        }, 5);
    }
}
