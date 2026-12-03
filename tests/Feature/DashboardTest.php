<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00')); // a Wednesday, midday
    }

    private function owner(string $venue = 'Hall'): User
    {
        return User::factory()->create(['tenant_id' => Tenant::createForVenue($venue)->id]);
    }

    private function book(Court $c, string $when, int $hours, int $cents, array $over = []): Booking
    {
        $start = Carbon::parse($when);

        return Booking::create(array_merge([
            'court_id' => $c->id, 'customer_name' => 'Cust', 'customer_phone' => '1',
            'starts_at' => $start, 'ends_at' => $start->copy()->addHours($hours), 'total_cents' => $cents,
        ], $over));
    }

    public function test_empty_venue_shows_setup_guide(): void
    {
        $this->actingAs($this->owner())->get('/dashboard')->assertOk()->assertSee('Get started')->assertSee('No bookings today.');
    }

    public function test_figures_are_correct_and_exclude_cancelled(): void
    {
        $this->actingAs($this->owner());
        $c1 = Court::create(['name' => 'C1', 'hourly_rate_cents' => 2000]);
        Court::create(['name' => 'C2', 'hourly_rate_cents' => 2000]);

        $this->book($c1, '2026-12-09 18:00', 3, 6000, ['customer_name' => 'Today Player', 'source' => 'online']);
        $this->book($c1, '2026-12-09 09:00', 1, 9900, ['status' => 'cancelled']);
        $this->book($c1, '2026-12-10 10:00', 1, 2000);   // tomorrow, same week
        $this->book($c1, '2026-12-01 10:00', 1, 5000);   // earlier this month, past week

        $r = $this->get('/dashboard')->assertOk();
        $r->assertViewHas('todays', fn ($t) => $t->count() === 1);
        $r->assertViewHas('upcomingCount', 2);
        $r->assertViewHas('revenueToday', 6000);
        $r->assertViewHas('revenueWeek', 8000);
        $r->assertViewHas('revenueMonth', 13000);
        $r->assertViewHas('utilization', 10); // 3 booked hours / (15 open hours x 2 courts)
        $r->assertSee('Today Player')->assertSee('online');
    }

    public function test_dashboard_only_counts_own_venue(): void
    {
        $a = $this->owner('A');
        $this->actingAs($a);
        $this->book(Court::create(['name' => 'A1']), '2026-12-09 18:00', 1, 1000);

        $b = $this->owner('B');
        $this->actingAs($b);
        $this->get('/dashboard')->assertViewHas('todays', fn ($t) => $t->isEmpty())->assertViewHas('revenueMonth', 0);
    }

    public function test_trial_banner_shows_days_left(): void
    {
        $o = $this->owner();
        $o->tenant->update(['trial_ends_at' => now()->addDays(5)]);
        $this->actingAs($o)->get('/dashboard')->assertSee('5 days left');

        $o->tenant->update(['subscription_status' => 'active']);
        $this->get('/dashboard')->assertDontSee('Free trial');
    }
}
