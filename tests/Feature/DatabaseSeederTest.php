<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_without_admin_credentials_does_not_create_a_default_admin(): void
    {
        config([
            'kosku.initial_admin.email' => null,
            'kosku.initial_admin.password' => null,
        ]);

        $this->seed();

        $this->assertDatabaseMissing('users', ['email' => 'admin@example.com']);
    }

    public function test_seeder_creates_the_configured_super_admin_without_resetting_existing_passwords(): void
    {
        config([
            'kosku.initial_admin.name' => 'Pengelola Kos',
            'kosku.initial_admin.email' => 'pengelola@example.test',
            'kosku.initial_admin.password' => 'password-awal-yang-kuat',
        ]);

        $this->seed();

        $admin = User::where('email', 'pengelola@example.test')->firstOrFail();
        $this->assertSame('super_admin', $admin->role);
        $this->assertTrue(Hash::check('password-awal-yang-kuat', $admin->password));

        $admin->update(['password' => 'password-yang-sudah-diganti']);
        config(['kosku.initial_admin.password' => 'password-lama-di-konfigurasi']);

        $this->seed();

        $admin->refresh();
        $this->assertTrue(Hash::check('password-yang-sudah-diganti', $admin->password));
    }
}
