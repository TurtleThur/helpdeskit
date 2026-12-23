<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Pendaftar Liar',
            'email' => 'liar@helpdesk.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'liar@helpdesk.test']);
    }

    public function test_only_admin_can_open_account_pages(): void
    {
        $this->actingAs($this->makeUser())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->makeUser())->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($this->makeUser('technician'))->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->makeUser('technician'))->get(route('admin.technicians.create'))->assertForbidden();

        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.technicians.create'))->assertOk();
    }

    public function test_only_admin_can_create_user_account(): void
    {
        $payload = [
            'name' => 'Akun Baru',
            'email' => 'akun.baru@helpdesk.test',
            'role' => 'user',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->actingAs($this->makeUser())->post(route('admin.users.store'), $payload)->assertForbidden();
        $this->actingAs($this->makeUser('technician'))->post(route('admin.users.store'), $payload)->assertForbidden();

        $this->actingAs($this->makeUser('admin'))->post(route('admin.users.store'), $payload)->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'akun.baru@helpdesk.test')->firstOrFail();
        $this->assertSame('user', $created->role);
        $this->assertTrue(Hash::check('password123', $created->password));
    }

    public function test_only_admin_can_create_technician_account(): void
    {
        $category = $this->makeCategory();
        $payload = [
            'name' => 'Teknisi Baru',
            'email' => 'teknisi.baru@helpdesk.test',
            'employee_code' => 'TK-BARU',
            'specialization' => 'Jaringan',
            'max_active_tickets' => 3,
            'categories' => [$category->id],
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->actingAs($this->makeUser())->post(route('admin.technicians.store'), $payload)->assertForbidden();

        $this->actingAs($this->makeUser('admin'))->post(route('admin.technicians.store'), $payload)->assertRedirect(route('admin.technicians.index'));

        $created = User::where('email', 'teknisi.baru@helpdesk.test')->firstOrFail();
        $this->assertSame('technician', $created->role);
        $this->assertNotNull($created->technician);
        // Kode dari request diabaikan; sistem yang membuatnya.
        $this->assertSame('TK-001', $created->technician->employee_code);
    }
}
