<?php

use App\Http\Controllers\AdminVenueController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VenueSettingsController;
use App\Http\Controllers\PublicBookingController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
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

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');
});

Route::middleware(['auth', 'verified', 'role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/venues', [AdminVenueController::class, 'index'])->name('venues');
    Route::patch('/venues/{tenant}', [AdminVenueController::class, 'update'])->name('venues.update');
});

require __DIR__ . '/auth.php';
