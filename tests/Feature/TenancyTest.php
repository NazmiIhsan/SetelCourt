<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $venue = 'Venue A'): User
    {
        $tenant = Tenant::createForVenue($venue);

        return User::factory()->create(['tenant_id' => $tenant->id]);
    }

    public function test_registration_creates_tenant_and_owner(): void
    {
        $this->post('/register', [
            'name' => 'Ali', 'venue_name' => 'Setel Hall', 'email' => 'ali@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ]);

        $user = User::firstWhere('email', 'ali@example.com');
        $this->assertSame('Setel Hall', $user->tenant->name);
        $this->assertTrue($user->hasRole('tenant_owner'));
    }

    public function test_tenants_cannot_see_each_others_courts(): void
    {
        $this->actingAs($this->owner('A'));
        Court::create(['name' => 'A1']);
        $this->actingAs($this->owner('B'));
        Court::create(['name' => 'B1']);

        $this->assertSame(['B1'], Court::pluck('name')->all());
    }

    public function test_plan_limits_courts(): void
    {
        $this->actingAs($this->owner());
        foreach (['1', '2', '3'] as $n) {
            $this->post('/courts', ['name' => "Court $n", 'hourly_rate' => 20]);
        }
        $this->post('/courts', ['name' => 'Court 4', 'hourly_rate' => 20])->assertSessionHasErrors('name');
        $this->assertSame(3, Court::count());
    }

    public function test_double_booking_is_rejected(): void
    {
        $this->actingAs($this->owner());
        $court = Court::create(['name' => 'C1', 'hourly_rate_cents' => 2000]);
        $start = now()->addDay()->setMinute(0)->setSecond(0)->format('Y-m-d\TH:i');

        $payload = ['court_id' => $court->id, 'customer_name' => 'Sam', 'starts_at' => $start, 'hours' => 2];
        $this->post('/bookings', $payload);
        $this->post('/bookings', $payload)->assertSessionHasErrors('starts_at');

        $this->assertSame(1, Booking::count());
        $this->assertSame(4000, Booking::first()->total_cents);
    }

    public function test_cannot_book_another_tenants_court(): void
    {
        $this->actingAs($this->owner('A'));
        $court = Court::create(['name' => 'A1']);

        $this->actingAs($this->owner('B'));
        $this->post('/bookings', [
            'court_id' => $court->id, 'customer_name' => 'X',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'hours' => 1,
        ])->assertSessionHasErrors('court_id');
    }

    public function test_expired_trial_redirects_to_billing(): void
    {
        $user = $this->owner();
        $user->tenant->update(['trial_ends_at' => now()->subDay()]);

        $this->actingAs($user)->get('/courts')->assertRedirect(route('billing'));
    }
}
