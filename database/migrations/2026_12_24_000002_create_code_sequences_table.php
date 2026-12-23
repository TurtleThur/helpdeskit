<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_sequences', function (Blueprint $table) {
            $table->string('name', 40)->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        // Lanjutkan dari nomor TK- terbesar yang sudah dipakai; kode lama tidak diubah.
        $last = DB::table('technicians')->pluck('employee_code')
            ->map(fn (string $code) => preg_match('/^TK-(\d+)$/', $code, $m) ? (int) $m[1] : 0)
            ->max();

        DB::table('code_sequences')->insert(['name' => 'technician', 'last_number' => (int) $last]);
    }

    public function down(): void
    {
        Schema::dropIfExists('code_sequences');
    }
};
