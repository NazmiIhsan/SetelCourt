<?php

namespace Tests\Feature;

use App\Mail\VenueWelcome;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAddVenueTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $u = User::factory()->create();
        $u->assignRole(Role::findOrCreate('super_admin'));

        return $u;
    }

    public function test_admin_creates_a_venue_and_the_owner_gets_a_welcome_email(): void
    {
        Mail::fake();

        $this->actingAs($this->superAdmin())->post('/admin/venues', [
            'venue_name' => 'Smash Hall', 'name' => 'Aina', 'email' => 'Aina@Example.test', 'plan' => 'pro',
        ])->assertRedirect();

        $tenant = Tenant::where('name', 'Smash Hall')->firstOrFail();
        $this->assertSame('pro', $tenant->plan);
        $this->assertSame('trialing', $tenant->subscription_status);

        $owner = User::where('email', 'aina@example.test')->firstOrFail();
        $this->assertSame($tenant->id, $owner->tenant_id);
        $this->assertTrue($owner->hasRole('tenant_owner'));
        Mail::assertQueued(VenueWelcome::class, fn ($m) => $m->hasTo('aina@example.test'));
    }

    public function test_welcome_link_lets_the_owner_choose_a_password(): void
    {
        $this->actingAs($this->superAdmin())->post('/admin/venues', [
            'venue_name' => 'Smash Hall', 'name' => 'Aina', 'email' => 'aina@example.test', 'plan' => 'starter',
        ]);
        auth()->logout();

        $owner = User::where('email', 'aina@example.test')->firstOrFail();
        $token = Password::createToken($owner);

        $this->post('/reset-password', ['token' => $token, 'email' => $owner->email, 'password' => 'a-good-pass-123', 'password_confirmation' => 'a-good-pass-123'])
            ->assertRedirect('/login');
        $this->post('/login', ['email' => $owner->email, 'password' => 'a-good-pass-123'])->assertRedirect('/dashboard');
    }

    public function test_used_email_and_non_admins_are_refused(): void
    {
        $admin = $this->superAdmin();
        $data = ['venue_name' => 'Smash Hall', 'name' => 'Aina', 'email' => $admin->email, 'plan' => 'starter'];

        $this->actingAs($admin)->post('/admin/venues', $data)->assertSessionHasErrors('email');
        $this->assertSame(0, Tenant::count());

        $owner = User::factory()->create();
        $owner->assignRole(Role::findOrCreate('tenant_owner'));
        $this->actingAs($owner)->post('/admin/venues', ['email' => 'x@example.test'] + $data)->assertForbidden();
    }
}
