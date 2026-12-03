<?php

namespace Tests\Feature;

use App\Mail\BookingCancelled;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminControlTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole(Role::findOrCreate('super_admin'));

        return $u;
    }

    private function venueWithOwner(string $name = 'Hall'): array
    {
        $t = Tenant::createForVenue($name);
        $o = User::factory()->create(['tenant_id' => $t->id]);
        $o->assignRole(Role::findOrCreate('tenant_owner'));

        return [$t, $o];
    }

    public function test_all_admin_pages_are_super_admin_only(): void
    {
        [$t, $owner] = $this->venueWithOwner();
        $urls = ["/admin/venues/{$t->id}", '/admin/users', '/admin/bookings', '/admin/settings'];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->actingAs($owner);
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->actingAs($this->admin());
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_super_admin_dashboard_redirects_to_venues(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertRedirect(route('admin.venues'));
    }

    public function test_venue_detail_shows_revenue_and_plan_can_change(): void
    {
        [$t, $owner] = $this->venueWithOwner();
        $this->actingAs($owner);
        $c = Court::create(['name' => 'C1', 'hourly_rate_cents' => 3000]);
        Booking::create(['court_id' => $c->id, 'customer_name' => 'A', 'customer_phone' => '1', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'total_cents' => 3000]);

        $this->actingAs($this->admin());
        $this->get("/admin/venues/{$t->id}")->assertSee('RM 30.00');

        $this->patch("/admin/venues/{$t->id}/plan", ['plan' => 'pro', 'subscription_status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame('pro', $t->fresh()->plan);
        $this->patch("/admin/venues/{$t->id}/plan", ['plan' => 'bogus', 'subscription_status' => 'active'])->assertSessionHasErrors('plan');
    }

    public function test_platform_settings_override_defaults(): void
    {
        $this->actingAs($this->admin())->put('/admin/settings', [
            'trial_days' => 30, 'opens_at' => 9, 'closes_at' => 21,
            'plans' => [
                'starter' => ['price_myr' => 59, 'max_courts' => 2],
                'pro' => ['price_myr' => 149, 'max_courts' => 10],
                'unlimited' => ['price_myr' => 399, 'max_courts' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(30, PlatformSettings::trialDays());
        $this->assertSame(59, PlatformSettings::plans()['starter']['price_myr']);
        $this->assertNull(PlatformSettings::plans()['unlimited']['max_courts']);

        $t = Tenant::createForVenue('New');
        $this->assertSame([9, 21], [$t->opens_at, $t->closes_at]);
        $this->assertTrue($t->trial_ends_at->between(now()->addDays(29), now()->addDays(31)));
        $this->assertSame(2, $t->maxCourts());
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->admin())->put('/admin/settings', [
            'trial_days' => 30, 'opens_at' => 20, 'closes_at' => 10,
            'plans' => ['starter' => ['price_myr' => -1, 'max_courts' => 0]],
        ])->assertSessionHasErrors(['closes_at', 'plans.starter.price_myr', 'plans.starter.max_courts']);
    }

    public function test_disabled_user_cannot_log_in_or_keep_session(): void
    {
        [, $owner] = $this->venueWithOwner();
        $admin = $this->admin();

        $this->actingAs($admin)->patch("/admin/users/{$owner->id}/toggle");
        $this->assertNotNull($owner->fresh()->disabled_at);

        auth()->logout();
        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($owner->fresh())->get('/courts')->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs($admin)->patch("/admin/users/{$owner->id}/toggle");
        $this->assertNull($owner->fresh()->disabled_at);
    }

    public function test_admin_cannot_disable_self(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/toggle")->assertSessionHasErrors('user');
        $this->assertNull($admin->fresh()->disabled_at);
    }

    public function test_admin_can_send_reset_link(): void
    {
        Notification::fake();
        [, $owner] = $this->venueWithOwner();
        $this->actingAs($this->admin())->post("/admin/users/{$owner->id}/reset-link")->assertSessionHas('status');
        Notification::assertSentTo($owner, \Illuminate\Auth\Notifications\ResetPassword::class);
    }

    public function test_impersonation_round_trip(): void
    {
        [$t, $owner] = $this->venueWithOwner();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/users/{$owner->id}/impersonate")->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->get('/courts')->assertOk()->assertSee('Return to admin');
        $this->get('/admin/users')->assertForbidden();
        $this->post('/billing', ['plan' => 'pro'])->assertForbidden();

        $this->post('/impersonate/stop')->assertRedirect(route('admin.users'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_cannot_fake_impersonation_stop_or_impersonate_admins(): void
    {
        [, $owner] = $this->venueWithOwner();
        $this->actingAs($owner)->post('/impersonate/stop')->assertForbidden();

        $other = $this->admin();
        $this->actingAs($this->admin())->post("/admin/users/{$other->id}/impersonate")->assertSessionHasErrors('user');
    }

    public function test_admin_can_search_and_cancel_bookings_across_venues(): void
    {
        Mail::fake();
        [, $o1] = $this->venueWithOwner('A');
        [, $o2] = $this->venueWithOwner('B');
        foreach ([[$o1, 'Aisha'], [$o2, 'Budi']] as [$o, $name]) {
            $this->actingAs($o);
            $c = Court::create(['name' => 'C', 'hourly_rate_cents' => 1000]);
            Booking::create(['court_id' => $c->id, 'customer_name' => $name, 'customer_phone' => '1', 'customer_email' => "$name@example.com",
                'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'total_cents' => 1000]);
        }

        $this->actingAs($this->admin());
        $this->get('/admin/bookings')->assertSee('Aisha')->assertSee('Budi');
        $this->get('/admin/bookings?q=Budi')->assertSee('Budi')->assertDontSee('Aisha');

        $b = Booking::withoutGlobalScopes()->where('customer_name', 'Budi')->first();
        $this->delete("/admin/bookings/{$b->id}");
        $this->assertSame('cancelled', $b->fresh()->status);
        Mail::assertQueued(BookingCancelled::class);
    }
}
