<?php

namespace Tests\Feature;

use App\Exceptions\SlotTakenException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReserveBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_court_can_only_be_reserved_once_for_overlapping_times(): void
    {
        $tenant = Tenant::createForVenue('Smash Hall');
        $court = Court::forceCreate(['tenant_id' => $tenant->id, 'name' => 'Court A', 'hourly_rate_cents' => 2500]);
        $other = Court::forceCreate(['tenant_id' => $tenant->id, 'name' => 'Court B', 'hourly_rate_cents' => 2500]);
        $at = fn (int $hour) => today()->addDay()->setTime($hour, 0);
        $make = fn (Court $c, int $from, int $to) => Booking::reserve($c, $at($from), $at($to), ['customer_name' => 'A', 'customer_phone' => '1', 'total_cents' => 2500]);

        $make($court, 20, 22);

        foreach ([[20, 21], [21, 22], [19, 21], [21, 23], [19, 23]] as [$from, $to]) {
            try {
                $make($court, $from, $to);
                $this->fail("Overlapping booking {$from}-{$to} was allowed.");
            } catch (SlotTakenException) {
                $this->addToAssertionCount(1);
            }
        }

        $make($court, 22, 23);  // starts exactly when the first ends
        $make($court, 18, 20);  // ends exactly when the first starts
        $make($other, 20, 22);  // same time, different court

        $this->assertSame(4, Booking::withoutGlobalScopes()->count());
    }
}
