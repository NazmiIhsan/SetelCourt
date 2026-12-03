<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set: no super admin created. Run `php artisan admin:create`.');

            return;
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            ['name' => 'Super Admin', 'password' => $password] // 'hashed' cast hashes it
        );

        $admin->assignRole(Role::findOrCreate('super_admin'));
    }
}
