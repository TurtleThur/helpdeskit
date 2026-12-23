<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_messages', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('chatbot_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('guide_article_id')->nullable();
            $table->unsignedSmallInteger('guide_step')->default(0);
        });

        Schema::table('technicians', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_active_tickets')->default(3)->change();
        });
        DB::table('technicians')->where('max_active_tickets', '>', 3)->update(['max_active_tickets' => 3]);

        // Konfirmasi manual teknisi dihapus: penugasan yang menggantung dianggap diterima.
        DB::table('ticket_assignments')->where('status', 'pending')
            ->update(['status' => 'accepted', 'responded_at' => now(), 'expires_at' => null]);
        DB::table('tickets')->where('status', 'waiting_confirmation')
            ->update(['status' => 'assigned', 'assignment_expires_at' => null]);
    }

    public function down(): void
    {
        Schema::table('ticket_messages', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
        Schema::table('chatbot_sessions', function (Blueprint $table) {
            $table->dropColumn(['guide_article_id', 'guide_step']);
        });
        Schema::table('technicians', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_active_tickets')->default(5)->change();
        });
    }
};
