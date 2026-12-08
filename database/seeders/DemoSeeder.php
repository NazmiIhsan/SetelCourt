<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Local-only demo accounts: `php artisan db:seed --class=DemoSeeder`.
 * These passwords are public in the repository, so this refuses to run outside local.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->error('DemoSeeder only runs when APP_ENV=local.');

            return;
        }

        $admin = User::firstOrCreate(['email' => 'admin@example.test'], ['name' => 'Platform Admin', 'password' => 'admin-pass-1234']);
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole(Role::findOrCreate('super_admin'));

        if (User::where('email', 'demo@example.test')->exists()) {
            return;
        }

        $tenant = Tenant::createForVenue('Setel Badminton Hall');
        $owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Demo Owner', 'email' => 'demo@example.test', 'password' => 'demo-pass-1234']);
        $owner->forceFill(['email_verified_at' => now()])->save();
        $owner->assignRole(Role::findOrCreate('tenant_owner'));

        foreach ([['Court 1', 2500], ['Court 2', 2500], ['Court 3', 3000]] as [$name, $rate]) {
            $court = new Court(['name' => $name, 'hourly_rate_cents' => $rate]);
            $court->tenant_id = $tenant->id;
            $court->save();
        }
    }
}
