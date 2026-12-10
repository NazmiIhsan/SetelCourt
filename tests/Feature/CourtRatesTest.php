<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtRate;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CourtRatesTest extends TestCase
{
    use RefreshDatabase;

    private function setUpVenue(): array
    {
        $tenant = Tenant::createForVenue('Smash Hall');
        $court = Court::forceCreate(['tenant_id' => $tenant->id, 'name' => 'Court A', 'hourly_rate_cents' => 2000]);
        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        $owner->assignRole(Role::findOrCreate('tenant_owner'));

        return [$tenant, $court, $owner];
    }

    public function test_price_follows_weekday_weekend_and_day_night_rules(): void
    {
        [$tenant, $court] = $this->setUpVenue();
        foreach ([[[6, 7], 0, 24, 3000], [[1, 2, 3, 4, 5], 18, 24, 4000]] as [$days, $from, $to, $rate]) {
            CourtRate::forceCreate(['tenant_id' => $tenant->id, 'court_id' => $court->id, 'days' => $days, 'start_hour' => $from, 'end_hour' => $to, 'rate_cents' => $rate]);
        }
        $court->load('rates');

        $monday = now()->next('Monday')->startOfDay();
        $saturday = now()->next('Saturday')->startOfDay();

        $this->assertSame(2000, $court->rateForHour($monday->copy()->setTime(10, 0)));
        $this->assertSame(4000, $court->rateForHour($monday->copy()->setTime(18, 0)));
        $this->assertSame(3000, $court->rateForHour($saturday->copy()->setTime(9, 0)));
        $this->assertSame(2000 + 4000, $court->priceFor($monday->copy()->setTime(17, 0), $monday->copy()->setTime(19, 0)));
    }

    public function test_owner_can_add_a_rule_for_all_courts_and_it_prices_the_booking(): void
    {
        [$tenant, $court, $owner] = $this->setUpVenue();
        $second = Court::forceCreate(['tenant_id' => $tenant->id, 'name' => 'Court B', 'hourly_rate_cents' => 2000]);

        $this->actingAs($owner)->post('/court-rates', [
            'court_id' => $court->id, 'all_courts' => 1, 'days' => [1, 2, 3, 4, 5, 6, 7],
            'start_hour' => 18, 'end_hour' => 24, 'rate' => '35.50', 'label' => 'Peak',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, CourtRate::withoutGlobalScopes()->count());

        $when = today()->addDay()->setTime(19, 0);
        $this->actingAs($owner)->post('/bookings', ['court_id' => $second->id, 'customer_name' => 'Ali', 'starts_at' => $when->format('Y-m-d H:i'), 'hours' => 2])->assertSessionHasNoErrors();
        $this->assertSame(7100, Booking::withoutGlobalScopes()->first()->total_cents);
    }

    public function test_bad_rules_are_rejected_and_other_venues_cannot_touch_them(): void
    {
        [$tenant, $court, $owner] = $this->setUpVenue();

        $this->actingAs($owner)->post('/court-rates', ['court_id' => $court->id, 'days' => [1], 'start_hour' => 20, 'end_hour' => 18, 'rate' => 10])->assertSessionHasErrors('end_hour');
        $this->actingAs($owner)->post('/court-rates', ['court_id' => $court->id, 'start_hour' => 8, 'end_hour' => 10, 'rate' => 10])->assertSessionHasErrors('days');

        $rate = CourtRate::forceCreate(['tenant_id' => $tenant->id, 'court_id' => $court->id, 'days' => [1], 'start_hour' => 8, 'end_hour' => 10, 'rate_cents' => 500]);
        $other = Tenant::createForVenue('Other Hall');
        $stranger = User::factory()->create(['tenant_id' => $other->id]);
        $stranger->assignRole(Role::findOrCreate('tenant_owner'));

        $this->actingAs($stranger)->delete("/court-rates/{$rate->id}")->assertNotFound();
        $this->actingAs($stranger)->post('/court-rates', ['court_id' => $court->id, 'days' => [1], 'start_hour' => 8, 'end_hour' => 10, 'rate' => 1])->assertNotFound();
        $this->assertSame(1, CourtRate::withoutGlobalScopes()->count());
    }
}
