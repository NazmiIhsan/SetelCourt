<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBookingTest extends TestCase
{
    use RefreshDatabase;

    private function venue(string $name = 'Hall A'): array
    {
        $tenant = Tenant::createForVenue($name);
        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->actingAs($owner);
        $court = Court::create(['name' => 'C1', 'hourly_rate_cents' => 2500]);
        auth()->logout();

        return [$tenant, $court];
    }

    private function payload(Court $court, array $over = []): array
    {
        return array_merge([
            'court_id' => $court->id, 'date' => now()->addDay()->toDateString(), 'hour' => 10, 'hours' => 2,
            'customer_name' => 'Aisha', 'customer_phone' => '0123456789',
        ], $over);
    }

    public function test_guest_sees_venue_page(): void
    {
        [$tenant] = $this->venue();
        $this->get("/v/{$tenant->slug}")->assertOk()->assertSee('Hall A')->assertSee('C1');
    }

    public function test_guest_can_book_and_sees_confirmation(): void
    {
        [$tenant, $court] = $this->venue();
        $res = $this->post("/v/{$tenant->slug}", $this->payload($court));

        $b = Booking::withoutGlobalScopes()->first();
        $this->assertSame($tenant->id, $b->tenant_id);
        $this->assertSame(5000, $b->total_cents);
        $this->assertSame('online', $b->source);
        $res->assertRedirect(route('public.confirmed', [$tenant->slug, $b->id]));
        $this->get(route('public.confirmed', [$tenant->slug, $b->id]))->assertOk()->assertSee("You're booked", false);
    }

    public function test_confirmation_page_not_viewable_without_booking_flash(): void
    {
        [$tenant, $court] = $this->venue();
        $this->post("/v/{$tenant->slug}", $this->payload($court));
        $b = Booking::withoutGlobalScopes()->first();
        $this->flushSession();
        $this->get(route('public.confirmed', [$tenant->slug, $b->id]))->assertNotFound();
    }

    public function test_double_booking_rejected(): void
    {
        [$tenant, $court] = $this->venue();
        $this->post("/v/{$tenant->slug}", $this->payload($court));
        $this->post("/v/{$tenant->slug}", $this->payload($court, ['hour' => 11, 'hours' => 1]))->assertSessionHasErrors('hour');
        $this->assertSame(1, Booking::withoutGlobalScopes()->count());
    }

    public function test_cannot_book_court_of_another_venue(): void
    {
        [$a] = $this->venue('A');
        [, $courtB] = $this->venue('B');
        $this->post("/v/{$a->slug}", $this->payload($courtB))->assertSessionHasErrors('court_id');
        $this->assertSame(0, Booking::withoutGlobalScopes()->count());
    }

    public function test_cannot_book_past_closing_or_in_the_past(): void
    {
        [$tenant, $court] = $this->venue();
        $this->post("/v/{$tenant->slug}", $this->payload($court, ['hour' => 22, 'hours' => 2]))->assertSessionHasErrors('hours');
        $this->post("/v/{$tenant->slug}", $this->payload($court, ['date' => now()->subDay()->toDateString()]))->assertSessionHasErrors('date');
        $this->assertSame(0, Booking::withoutGlobalScopes()->count());
    }

    public function test_expired_venue_cannot_take_bookings(): void
    {
        [$tenant, $court] = $this->venue();
        $tenant->update(['trial_ends_at' => now()->subDay()]);
        $this->post("/v/{$tenant->slug}", $this->payload($court))->assertForbidden();
        $this->get("/v/{$tenant->slug}")->assertSee("isn't taking online bookings", false);
    }
}
