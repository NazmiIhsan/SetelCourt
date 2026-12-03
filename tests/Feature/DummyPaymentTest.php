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

class DummyPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $owner;
    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.driver' => 'dummy']);
        Mail::fake();

        $this->tenant = Tenant::createForVenue('Hall');
        $this->owner = User::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->owner->assignRole(Role::findOrCreate('tenant_owner'));
        $this->actingAs($this->owner);
        $this->court = Court::create(['name' => 'C1', 'hourly_rate_cents' => 2500]);
        auth()->logout();
    }

    private function book(array $over = [])
    {
        return $this->post("/v/{$this->tenant->slug}", array_merge([
            'court_id' => $this->court->id, 'date' => now()->addDay()->toDateString(), 'hour' => 10, 'hours' => 2,
            'customer_name' => 'Aisha', 'customer_phone' => '012', 'customer_email' => 'aisha@example.com',
        ], $over));
    }

    private function pending(): Booking
    {
        return Booking::withoutGlobalScopes()->firstOrFail();
    }

    public function test_booking_goes_to_checkout_and_holds_slot_without_emails(): void
    {
        $this->book()->assertRedirect(route('pay.dummy', $this->pending()->payment_ref));

        $b = $this->pending();
        $this->assertSame(['pending', 'pending', 5000], [$b->status, $b->payment_status, $b->total_cents]);
        Mail::assertNothingQueued();

        // Someone else cannot take the held slot
        $this->book(['customer_name' => 'Other'])->assertSessionHasErrors('hour');
        $this->assertSame(1, Booking::withoutGlobalScopes()->count());
    }

    public function test_paying_confirms_and_sends_emails(): void
    {
        $this->book();
        $b = $this->pending();

        $this->get("/pay/{$b->payment_ref}")->assertOk()->assertSee('TEST MODE')->assertSee('50.00');
        $this->post("/pay/{$b->payment_ref}", ['outcome' => 'pay'])->assertRedirect(route('public.confirmed', [$this->tenant->slug, $b->id]));

        $b->refresh();
        $this->assertSame(['confirmed', 'paid'], [$b->status, $b->payment_status]);
        $this->assertNotNull($b->paid_at);
        Mail::assertQueued(BookingConfirmed::class);
        Mail::assertQueued(NewOnlineBooking::class);
        $this->get(route('public.confirmed', [$this->tenant->slug, $b->id]))->assertSee('Paid: RM 50.00');
    }

    public function test_failed_or_cancelled_payment_frees_the_slot(): void
    {
        foreach (['fail' => 'failed', 'cancel' => 'expired'] as $outcome => $status) {
            Booking::withoutGlobalScopes()->delete();
            $this->book();
            $b = $this->pending();
            $this->post("/pay/{$b->payment_ref}", ['outcome' => $outcome])->assertSessionHasErrors('hour');

            $this->assertSame(['cancelled', $status], [$b->fresh()->status, $b->fresh()->payment_status]);
            $this->book(['customer_name' => 'Next'])->assertSessionHasNoErrors(); // slot is free again
        }
        Mail::assertNothingQueued();
    }

    public function test_expired_hold_cannot_be_paid_and_slot_is_free(): void
    {
        $this->book();
        $b = $this->pending();
        $b->update(['hold_expires_at' => now()->subMinute()]);

        $this->post("/pay/{$b->payment_ref}", ['outcome' => 'pay'])->assertSessionHasErrors('hour');
        $this->assertSame('cancelled', $b->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_expired_hold_frees_slot_even_before_cleanup_and_command_cleans_up(): void
    {
        $this->book();
        $this->pending()->update(['hold_expires_at' => now()->subMinute()]);

        $this->book(['customer_name' => 'Next'])->assertSessionHasNoErrors();

        $this->artisan('bookings:expire-pending')->assertSuccessful();
        $this->assertSame(1, Booking::withoutGlobalScopes()->where('status', 'pending')->count());
        $this->assertSame(1, Booking::withoutGlobalScopes()->where('payment_status', 'expired')->count());
    }

    public function test_settled_checkout_cannot_be_paid_twice(): void
    {
        $this->book();
        $b = $this->pending();
        $this->post("/pay/{$b->payment_ref}", ['outcome' => 'pay']);
        $this->post("/pay/{$b->payment_ref}", ['outcome' => 'pay']);

        Mail::assertQueued(BookingConfirmed::class, 1);
    }

    public function test_dummy_checkout_is_404_when_driver_off_and_ref_must_exist(): void
    {
        $this->get('/pay/nonexistent')->assertNotFound();

        $this->book();
        $ref = $this->pending()->payment_ref;
        config(['payments.driver' => 'none']);
        $this->get("/pay/{$ref}")->assertNotFound();
        $this->post("/pay/{$ref}", ['outcome' => 'pay'])->assertNotFound();
    }

    public function test_free_court_skips_checkout(): void
    {
        $this->actingAs($this->owner);
        $free = Court::create(['name' => 'Free', 'hourly_rate_cents' => 0]);
        auth()->logout();

        $this->book(['court_id' => $free->id])->assertRedirect();
        $this->assertSame('confirmed', $this->pending()->status);
        Mail::assertQueued(BookingConfirmed::class);
    }

    public function test_owner_marks_cash_paid_and_dashboard_shows_received(): void
    {
        config(['payments.driver' => 'none']);
        $this->book();
        $b = $this->pending();
        $this->assertSame(['confirmed', 'unpaid'], [$b->status, $b->payment_status]);

        $this->actingAs($this->owner)->patch("/bookings/{$b->id}/paid");
        $this->assertSame('paid', $b->fresh()->payment_status);

        $this->get('/dashboard')->assertViewHas('receivedMonth', 5000);
        $this->patch("/bookings/{$b->id}/paid")->assertStatus(422); // already paid
    }

    public function test_cancelling_a_paid_booking_refunds_it(): void
    {
        $this->book();
        $b = $this->pending();
        $this->post("/pay/{$b->payment_ref}", ['outcome' => 'pay']);

        $this->actingAs($this->owner)->delete("/bookings/{$b->id}");
        $this->assertSame(['cancelled', 'refunded'], [$b->fresh()->status, $b->fresh()->payment_status]);
        Mail::assertQueued(BookingCancelled::class);
    }

    public function test_pending_checkouts_do_not_count_as_revenue(): void
    {
        $this->book();
        $this->actingAs($this->owner)->get('/dashboard')
            ->assertViewHas('revenueMonth', 0)->assertViewHas('upcomingCount', 0);
    }
}
