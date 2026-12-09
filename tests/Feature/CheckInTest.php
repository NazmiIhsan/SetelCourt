<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmed;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use App\Models\User;
use App\Support\QrCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $venue): User
    {
        Role::findOrCreate('tenant_owner');
        $tenant = Tenant::createForVenue($venue);
        $user = User::factory()->create();
        $user->forceFill(['tenant_id' => $tenant->id])->save();
        $user->assignRole('tenant_owner');

        return $user;
    }

    private function booking(User $owner, array $attributes = []): Booking
    {
        $court = Court::forceCreate(['tenant_id' => $owner->tenant_id, 'name' => 'Court A', 'hourly_rate_cents' => 2500]);

        return Booking::forceCreate($attributes + [
            'tenant_id' => $owner->tenant_id, 'court_id' => $court->id,
            'customer_name' => 'Aina', 'customer_phone' => '012',
            'starts_at' => today()->setTime(20, 0), 'ends_at' => today()->setTime(21, 0),
            'total_cents' => 2500, 'status' => 'confirmed', 'payment_status' => 'paid',
        ]);
    }

    public function test_owner_checks_a_player_in_once(): void
    {
        $owner = $this->owner('Smash Hall');
        $booking = $this->booking($owner);

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $booking->checkin_code);

        $this->actingAs($owner)->get('/check-in?code=' . strtolower($booking->checkin_code))
            ->assertRedirect(route('checkin.show', $booking->checkin_code));
        $this->get($booking->checkinUrl())->assertOk()->assertSee('Aina')->assertSee('Paid RM 25.00');

        $this->post($booking->checkinUrl());
        $first = $booking->fresh()->checked_in_at;
        $this->assertNotNull($first);

        $this->travel(5)->minutes();
        $this->post($booking->checkinUrl())->assertSessionHasErrors('code');
        $this->assertEquals($first, $booking->fresh()->checked_in_at);
    }

    public function test_wrong_day_or_cancelled_bookings_are_refused(): void
    {
        $owner = $this->owner('Smash Hall');
        $tomorrow = $this->booking($owner, ['starts_at' => today()->addDay()->setTime(20, 0), 'ends_at' => today()->addDay()->setTime(21, 0)]);
        $cancelled = $this->booking($owner, ['status' => 'cancelled']);

        foreach ([$tomorrow, $cancelled] as $booking) {
            $this->actingAs($owner)->post($booking->checkinUrl())->assertSessionHasErrors('code');
            $this->assertNull($booking->fresh()->checked_in_at);
        }
    }

    public function test_another_venue_and_guests_cannot_use_the_code(): void
    {
        $booking = $this->booking($this->owner('Smash Hall'));

        $this->get($booking->checkinUrl())->assertRedirect('/login');
        $this->actingAs($this->owner('Other Hall'))->get($booking->checkinUrl())->assertNotFound();
        $this->post($booking->checkinUrl())->assertNotFound();
        $this->assertNull($booking->fresh()->checked_in_at);
    }

    public function test_confirmation_email_carries_a_png_qr_code(): void
    {
        $booking = $this->booking($this->owner('Smash Hall'));

        $this->assertStringContainsString($booking->checkin_code, (new BookingConfirmed($booking))->render());
        $this->assertSame([232, 232], array_slice(getimagesizefromstring(QrCode::png('x')), 0, 2));
    }

    public function test_live_timers_list_only_my_checked_in_players_still_on_court(): void
    {
        $this->travelTo(today()->setTime(20, 30));
        $owner = $this->owner('Smash Hall');
        $playing = $this->booking($owner, ['checked_in_at' => now()]);
        $this->booking($owner, ['customer_name' => 'NotArrived']);
        $this->booking($owner, ['checked_in_at' => now(), 'starts_at' => today()->setTime(10, 0), 'ends_at' => today()->setTime(11, 0)]);
        $this->booking($this->owner('Other Hall'), ['checked_in_at' => now()]);

        $this->actingAs($owner)->getJson('/check-in/live')->assertOk()
            ->assertJsonCount(1, 'bookings')
            ->assertJsonPath('bookings.0.id', $playing->id)
            ->assertJsonPath('warn_minutes', 10);
    }

    public function test_player_ticket_needs_the_signed_link_and_follows_the_check_in(): void
    {
        $this->travelTo(today()->setTime(20, 30));
        $booking = $this->booking($this->owner('Smash Hall'));

        $this->get("/ticket/{$booking->id}")->assertForbidden();
        $other = $this->booking($this->owner('Other Hall'));
        $this->get(str_replace("/ticket/{$booking->id}?", "/ticket/{$other->id}?", $booking->ticketUrl()))->assertForbidden();

        $this->get($booking->ticketUrl())->assertOk()->assertSee($booking->checkin_code);
        $this->getJson($booking->ticketUrl())->assertJsonPath('state', 'waiting');

        $booking->forceFill(['checked_in_at' => now()])->save();
        $this->getJson($booking->ticketUrl())->assertJsonPath('state', 'playing');

        $this->travelTo(today()->setTime(21, 1));
        $this->getJson($booking->ticketUrl())->assertJsonPath('state', 'over');
    }
}
