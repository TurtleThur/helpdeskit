<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_exceptions', function (Blueprint $table) {
            // Satu baris berlaku untuk semua teknisi, termasuk yang dibuat kemudian.
            $table->boolean('all_technicians')->default(false)->index();
            $table->unsignedBigInteger('technician_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('schedule_exceptions')->where('all_technicians', true)->delete();

        Schema::table('schedule_exceptions', function (Blueprint $table) {
            $table->dropIndex(['all_technicians']);
            $table->dropColumn('all_technicians');
            $table->unsignedBigInteger('technician_id')->nullable(false)->change();
        });
    }
};
