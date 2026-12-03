<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $u = User::factory()->create();
        $u->assignRole(Role::findOrCreate('super_admin'));

        return $u;
    }

    public function test_seeder_creates_no_admin_without_env(): void
    {
        config(['admin.email' => null, 'admin.password' => null]);
        $this->seed(AdminSeeder::class);
        $this->assertSame(0, User::count());
    }

    public function test_seeder_uses_configured_credentials(): void
    {
        config(['admin.email' => 'root@example.com', 'admin.password' => 'S3cret-pass-123']);
        $this->seed(AdminSeeder::class);

        $u = User::firstWhere('email', 'root@example.com');
        $this->assertTrue($u->hasRole('super_admin'));
        $this->assertTrue(\Hash::check('S3cret-pass-123', $u->password));
    }

    public function test_admin_create_command(): void
    {
        $this->artisan('admin:create', ['email' => 'Root@Example.com'])
            ->expectsQuestion('Password', 'Str0ngPassword12')
            ->expectsQuestion('Confirm password', 'Str0ngPassword12')
            ->assertSuccessful();

        $this->assertTrue(User::firstWhere('email', 'root@example.com')->hasRole('super_admin'));
    }

    public function test_admin_create_rejects_weak_password_and_venue_users(): void
    {
        $this->artisan('admin:create', ['email' => 'a@example.com'])
            ->expectsQuestion('Password', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();
        $this->assertSame(0, User::count());

        $tenant = Tenant::createForVenue('X');
        User::factory()->create(['email' => 'owner@example.com', 'tenant_id' => $tenant->id]);
        $this->artisan('admin:create', ['email' => 'owner@example.com'])->assertFailed();
    }

    public function test_only_super_admin_sees_venues(): void
    {
        $this->get('/admin/venues')->assertRedirect('/login');

        $owner = User::factory()->create(['tenant_id' => Tenant::createForVenue('Hall')->id]);
        $this->actingAs($owner)->get('/admin/venues')->assertForbidden();

        $this->actingAs($this->superAdmin())->get('/admin/venues')->assertOk()->assertSee('Hall');
    }

    public function test_admin_can_suspend_reactivate_and_extend(): void
    {
        $tenant = Tenant::createForVenue('Hall');
        $admin = $this->superAdmin();

        $this->actingAs($admin)->patch("/admin/venues/{$tenant->id}", ['action' => 'suspend']);
        $this->assertFalse($tenant->fresh()->isActive());

        $this->patch("/admin/venues/{$tenant->id}", ['action' => 'reactivate']);
        $this->assertTrue($tenant->fresh()->isActive());

        $tenant->update(['trial_ends_at' => now()->subDay(), 'subscription_status' => 'trialing']);
        $this->patch("/admin/venues/{$tenant->id}", ['action' => 'extend_trial']);
        $this->assertTrue($tenant->fresh()->isActive());

        $this->patch("/admin/venues/{$tenant->id}", ['action' => 'nonsense'])->assertSessionHasErrors('action');
    }

    public function test_venue_owner_cannot_use_admin_actions(): void
    {
        $tenant = Tenant::createForVenue('Hall');
        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->actingAs($owner)->patch("/admin/venues/{$tenant->id}", ['action' => 'suspend'])->assertForbidden();
        $this->assertTrue($tenant->fresh()->isActive());
    }
}
