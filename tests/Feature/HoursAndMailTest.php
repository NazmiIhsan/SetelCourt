<?php

namespace Tests\Feature;

use App\Mail\BookingCancelled;
use App\Mail\BookingConfirmed;
use App\Mail\NewOnlineBooking;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HoursAndMailTest extends TestCase
{
    use RefreshDatabase;

    private function setup_venue(): array
    {
        $tenant = Tenant::createForVenue('Hall A');
        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        $owner->assignRole(Role::findOrCreate('tenant_owner'));
        $this->actingAs($owner);
        $court = Court::create(['name' => 'C1', 'hourly_rate_cents' => 2000]);

        return [$tenant, $owner, $court];
    }

    private function payload(Court $court, array $over = []): array
    {
        return array_merge([
            'court_id' => $court->id, 'date' => now()->addDay()->toDateString(), 'hour' => 10, 'hours' => 1,
            'customer_name' => 'Aisha', 'customer_phone' => '012',
        ], $over);
    }

    public function test_owner_can_update_hours_and_public_booking_respects_them(): void
    {
        [$tenant, $owner, $court] = $this->setup_venue();
        $this->patch('/settings', ['name' => 'Hall A', 'opens_at' => 12, 'closes_at' => 20])->assertSessionHasNoErrors();
        auth()->logout();

        $this->post("/v/{$tenant->slug}", $this->payload($court, ['hour' => 10]))->assertSessionHasErrors('hour');
        $this->post("/v/{$tenant->slug}", $this->payload($court, ['hour' => 19, 'hours' => 2]))->assertSessionHasErrors('hours');
        $this->post("/v/{$tenant->slug}", $this->payload($court, ['hour' => 19, 'hours' => 1]))->assertSessionHasNoErrors();
    }

    public function test_invalid_hours_rejected_and_non_owner_blocked(): void
    {
        [, $owner] = $this->setup_venue();
        $this->patch('/settings', ['name' => 'X', 'opens_at' => 15, 'closes_at' => 10])->assertSessionHasErrors('closes_at');

        $staff = User::factory()->create(['tenant_id' => $owner->tenant_id]);
        $this->actingAs($staff)->patch('/settings', ['name' => 'X', 'opens_at' => 8, 'closes_at' => 22])->assertForbidden();
    }

    public function test_online_booking_emails_player_and_owner(): void
    {
        Mail::fake();
        [$tenant, $owner, $court] = $this->setup_venue();
        auth()->logout();

        $this->post("/v/{$tenant->slug}", $this->payload($court, ['customer_email' => 'aisha@example.com']));

        Mail::assertQueued(BookingConfirmed::class, fn ($m) => $m->hasTo('aisha@example.com'));
        Mail::assertQueued(NewOnlineBooking::class, fn ($m) => $m->hasTo($owner->email));
    }

    public function test_no_player_email_means_only_owner_alert(): void
    {
        Mail::fake();
        [$tenant, , $court] = $this->setup_venue();
        auth()->logout();

        $this->post("/v/{$tenant->slug}", $this->payload($court));

        Mail::assertNotQueued(BookingConfirmed::class);
        Mail::assertQueued(NewOnlineBooking::class);
    }

    public function test_cancelling_emails_player(): void
    {
        Mail::fake();
        [$tenant, , $court] = $this->setup_venue();
        auth()->logout();
        $this->post("/v/{$tenant->slug}", $this->payload($court, ['customer_email' => 'aisha@example.com']));

        $booking = Booking::withoutGlobalScopes()->first();
        $this->actingAs(User::find($tenant->users()->first()->id))->delete("/bookings/{$booking->id}");

        Mail::assertQueued(BookingCancelled::class, fn ($m) => $m->hasTo('aisha@example.com'));
    }

    public function test_mails_render(): void
    {
        [$tenant, , $court] = $this->setup_venue();
        $b = Booking::create(['court_id' => $court->id, 'customer_name' => 'Aisha', 'customer_phone' => '012',
            'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'total_cents' => 2000]);

        foreach ([new BookingConfirmed($b), new BookingCancelled($b), new NewOnlineBooking($b)] as $mail) {
            $this->assertStringContainsString('C1', $mail->render());
        }
    }
}
