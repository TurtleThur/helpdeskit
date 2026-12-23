<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->string('icon', 50)->default('bi-tag');
            $table->string('color', 20)->default('primary');
            $table->unsignedSmallInteger('sla_hours')->default(24);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('technicians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('employee_code', 30)->unique();
            $table->string('specialization', 120)->nullable();
            $table->unsignedTinyInteger('max_active_tickets')->default(5);
            $table->string('availability', 20)->default('offline')->index();
            $table->timestamp('last_assigned_at')->nullable();
            $table->unsignedInteger('total_completed')->default(0);
            $table->timestamps();
        });

        Schema::create('technician_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['technician_id', 'category_id']);
        });

        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0=Sunday ... 6=Saturday
            $table->string('shift', 20)->default('pagi'); // pagi, siang, malam, custom
            $table->time('start_time');
            $table->time('end_time');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['technician_id', 'day_of_week']);
        });

        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // holiday, leave, sick, break
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['technician_id', 'start_date', 'end_date'], 'schedule_exc_tech_dates_idx');
        });

        Schema::create('technician_presence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('offline')->index();
            $table->boolean('is_online')->default(false)->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_presence');
        Schema::dropIfExists('schedule_exceptions');
        Schema::dropIfExists('work_schedules');
        Schema::dropIfExists('technician_categories');
        Schema::dropIfExists('technicians');
        Schema::dropIfExists('categories');
    }
};
