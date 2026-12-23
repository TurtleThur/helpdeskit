<?php

namespace Tests\Feature;

use App\Models\TechnicianPresence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class TechnicianPresenceTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    public function test_technician_login_restores_offline_presence_to_ready(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category, ready: false, online: false);

        $this->post(route('login.attempt'), [
            'email' => $technician->user->email,
            'password' => 'password123',
        ])->assertRedirect();

        $presence = TechnicianPresence::where('technician_id', $technician->id)->firstOrFail();

        $this->assertSame('ready', $presence->status);
        $this->assertTrue($presence->is_online);
        $this->assertNotNull($presence->last_seen_at);
        $this->assertSame('ready', $technician->fresh()->availability);
    }

    public function test_technician_login_keeps_deliberately_busy_status(): void
    {
        $category = $this->makeCategory();
        $technician = $this->makeTechnician($category, ready: false, online: false);
        $technician->presence()->update(['status' => 'busy', 'is_online' => false]);

        $this->post(route('login.attempt'), [
            'email' => $technician->user->email,
            'password' => 'password123',
        ])->assertRedirect();

        $presence = $technician->presence()->firstOrFail();

        $this->assertSame('busy', $presence->status);
        $this->assertTrue($presence->is_online);
    }
}
