<?php

namespace Tests\Feature\Concerns;

use App\Models\Category;
use App\Models\Technician;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Support\Str;

trait CreatesHelpdeskFixtures
{
    protected function makeUser(string $role = 'user', array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'is_active' => true,
            'password' => 'password123',
        ], $attributes));
    }

    protected function makeCategory(array $attributes = []): Category
    {
        $name = $attributes['name'] ?? 'Jaringan '.Str::random(5);

        return Category::create(array_merge([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => 'Kategori pengujian',
            'icon' => 'bi-wifi',
            'color' => 'primary',
            'sla_hours' => 24,
            'is_active' => true,
        ], $attributes));
    }

    protected function makeTechnician(Category $category, array $attributes = [], bool $ready = true, bool $online = true): Technician
    {
        $user = $this->makeUser('technician', $attributes['user'] ?? []);

        $technician = Technician::create([
            'user_id' => $user->id,
            'employee_code' => 'TK-'.Str::upper(Str::random(6)),
            'specialization' => 'Umum',
            'max_active_tickets' => $attributes['max_active_tickets'] ?? 3,
        ]);

        $technician->categories()->attach($category->id);

        // Teknisi hanya "online" jika akunnya aktif dan sedang dalam jam kerja.
        if ($ready && $online) {
            $this->giveSchedule($technician);
        }

        return $technician->fresh(['user', 'categories', 'schedules']);
    }

    protected function giveSchedule(
        Technician $technician,
        string $start = '00:00:00',
        string $end = '23:59:59',
        ?string $breakStart = null,
        ?string $breakEnd = null,
    ): void {
        for ($day = 0; $day <= 6; $day++) {
            WorkSchedule::create([
                'technician_id' => $technician->id,
                'day_of_week' => $day,
                'shift' => 'custom',
                'start_time' => $start,
                'end_time' => $end,
                'break_start' => $breakStart,
                'break_end' => $breakEnd,
                'is_active' => true,
            ]);
        }
    }

    protected function ticketPayload(Category $category, array $attributes = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'subject' => 'Komputer tidak bisa terhubung ke jaringan',
            'description' => 'Sejak pagi perangkat tidak mendapatkan alamat IP dan tidak bisa membuka intranet.',
            'priority' => 'medium',
        ], $attributes);
    }
}
