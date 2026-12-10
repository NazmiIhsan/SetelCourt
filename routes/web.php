<?php

use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminVenueController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\CourtRateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DummyPaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\VenueSettingsController;
use App\Http\Controllers\PublicBookingController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', function (\Illuminate\Http\Request $request) {
    if ($request->user()->hasRole('super_admin')) {
        return redirect()->route('admin.venues');
    }

    return app(DashboardController::class)($request);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Public player booking (no login)
Route::get('/v/{slug}', [PublicBookingController::class, 'show'])->name('public.venue');
Route::post('/v/{slug}', [PublicBookingController::class, 'store'])->middleware('throttle:10,1')->name('public.book');
Route::get('/v/{slug}/confirmed/{booking}', [PublicBookingController::class, 'confirmed'])->name('public.confirmed');

// Player's ticket (signed link from the confirmation page and email)
Route::get('/ticket/{booking}', [TicketController::class, 'show'])->whereNumber('booking')->middleware('signed:relative')->name('ticket.show');

// Fake checkout (404s unless PAYMENT_DRIVER=dummy)
Route::get('/pay/{ref}', [DummyPaymentController::class, 'show'])->name('pay.dummy');
Route::post('/pay/{ref}', [DummyPaymentController::class, 'complete'])->middleware('throttle:20,1')->name('pay.dummy.complete');

Route::middleware('auth')->group(function () {
    Route::get('/billing', [BillingController::class, 'show'])->name('billing');
    Route::post('/billing', [BillingController::class, 'activate'])->name('billing.activate');
});

Route::middleware(['auth', 'verified', 'tenant.active'])->group(function () {
    Route::get('/courts', [CourtController::class, 'index'])->name('courts.index');
    Route::post('/courts', [CourtController::class, 'store'])->name('courts.store');
    Route::get('/settings', [VenueSettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [VenueSettingsController::class, 'update'])->name('settings.update');

    Route::delete('/courts/{court}', [CourtController::class, 'destroy'])->name('courts.destroy');
    Route::patch('/courts/{court}', [CourtController::class, 'update'])->name('courts.update');
    Route::post('/court-rates', [CourtRateController::class, 'store'])->name('court-rates.store');
    Route::delete('/court-rates/{rate}', [CourtRateController::class, 'destroy'])->name('court-rates.destroy');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::patch('/bookings/{booking}/paid', [BookingController::class, 'markPaid'])->name('bookings.paid');
    Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');
});

// Front desk check-in (the address inside each player's QR code)
Route::middleware(['auth', 'verified', 'role:super_admin|tenant_owner|staff', 'tenant.active'])->group(function () {
    Route::get('/check-in', [CheckInController::class, 'index'])->name('checkin.index');
    Route::get('/check-in/live', [CheckInController::class, 'live'])->name('checkin.live');
    Route::get('/check-in/{code}', [CheckInController::class, 'show'])->name('checkin.show');
    Route::post('/check-in/{code}', [CheckInController::class, 'store'])->name('checkin.store');
});

// Available while impersonating (the session holds the admin's id)
Route::post('/impersonate/stop', [ImpersonationController::class, 'stop'])->middleware('auth')->name('impersonate.stop');

Route::middleware(['auth', 'verified', 'role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/venues', [AdminVenueController::class, 'index'])->name('venues');
    Route::post('/venues', [AdminVenueController::class, 'store'])->name('venues.store');
    Route::get('/venues/{tenant}', [AdminVenueController::class, 'show'])->name('venues.show');
    Route::patch('/venues/{tenant}', [AdminVenueController::class, 'update'])->name('venues.update');
    Route::patch('/venues/{tenant}/plan', [AdminVenueController::class, 'changePlan'])->name('venues.plan');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users');
    Route::patch('/users/{user}/toggle', [AdminUserController::class, 'toggle'])->name('users.toggle');
    Route::post('/users/{user}/reset-link', [AdminUserController::class, 'resetLink'])->name('users.reset');
    Route::post('/users/{user}/impersonate', [AdminUserController::class, 'impersonate'])->name('users.impersonate');

    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings');
    Route::delete('/bookings/{booking}', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');

    Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
});

require __DIR__ . '/auth.php';
