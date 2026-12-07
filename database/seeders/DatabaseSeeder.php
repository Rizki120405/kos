<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $adminName = config('kosku.initial_admin.name', 'Pengelola Kos');
        $adminEmail = config('kosku.initial_admin.email');
        $adminPassword = config('kosku.initial_admin.password');

        if (filled($adminEmail) && filled($adminPassword)) {
            User::firstOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => $adminName,
                    'password' => $adminPassword,
                    'role' => 'super_admin',
                    'is_tenant' => false,
                ]
            );
        } elseif ($this->command) {
            $this->command->warn('Admin seeder dilewati. Isi KOSKU_ADMIN_EMAIL dan KOSKU_ADMIN_PASSWORD untuk membuat akun pengelola pertama.');
        }

        $this->call(PaymentMethodSeeder::class);

    }
}
