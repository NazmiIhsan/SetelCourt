<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@setelcourt.com'],
            [
                'name' => 'Super Admin',
                // 'phone' => '0123456789',
                'password' => Hash::make('super@dmin'),
            ]
        );

        $admin->assignRole('super_admin');
    }
}