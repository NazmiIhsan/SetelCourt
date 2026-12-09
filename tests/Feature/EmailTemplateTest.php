<?php

namespace Tests\Feature;

use App\Mail\BookingCancelled;
use App\Mail\BookingConfirmed;
use App\Mail\BookingReminder;
use App\Mail\NewOnlineBooking;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_booking_email_shows_the_booking_and_only_owners_see_player_contacts(): void
    {
        $tenant = Tenant::createForVenue('Smash Hall');
        $court = Court::forceCreate(['tenant_id' => $tenant->id, 'name' => 'Court A', 'hourly_rate_cents' => 2500]);
        $booking = Booking::forceCreate([
            'tenant_id' => $tenant->id, 'court_id' => $court->id,
            'customer_name' => '<b>Aina</b>', 'customer_phone' => '0123456789',
            'starts_at' => '2027-01-05 20:00', 'ends_at' => '2027-01-05 21:00',
            'total_cents' => 2500, 'status' => 'confirmed', 'payment_status' => 'unpaid',
        ]);

        foreach ([BookingConfirmed::class, BookingReminder::class, BookingCancelled::class, NewOnlineBooking::class] as $mail) {
            $html = (new $mail($booking->fresh()))->render();

            $this->assertStringContainsString('Court A', $html);
            $this->assertStringContainsString('Smash Hall', $html);
            $this->assertStringContainsString('8:00 PM', $html);
            $this->assertStringNotContainsString('<b>Aina</b>', $html);
            $this->assertSame($mail === NewOnlineBooking::class, str_contains($html, '0123456789'));
        }
    }
}
