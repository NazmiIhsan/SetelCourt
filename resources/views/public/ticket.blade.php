<x-public-layout :title="'Your ticket · ' . $tenant->name">
    <div class="bg-white p-6 rounded-lg shadow-sm space-y-4 text-center"
         id="ticket" data-id="{{ $booking->id }}" data-state="{{ $state }}" data-now="{{ now()->toIso8601String() }}"
         data-starts="{{ $booking->starts_at->toIso8601String() }}" data-ends="{{ $booking->ends_at->toIso8601String() }}"
         data-warn="{{ config('booking.ending_soon_minutes') }}">
        <div>
            <h1 class="text-xl font-semibold">{{ $tenant->name }}</h1>
            <p>{{ $booking->court->name }} · {{ $booking->customer_name }}</p>
            <p class="text-gray-600">{{ $booking->starts_at->format('l, j F · g:i A') }} – {{ $booking->ends_at->format('g:i A') }}</p>
            <p class="text-sm text-gray-600">
                RM {{ number_format($booking->total_cents / 100, 2) }}
                {{ $booking->payment_status === 'paid' ? 'paid' : ($booking->payment_status === 'unpaid' ? '· pay at the venue' : '· ' . $booking->payment_status) }}
            </p>
        </div>

        <div data-section="waiting" @class(['border-t pt-4', 'hidden' => $state !== 'waiting'])>
            <img src="data:image/png;base64,{{ base64_encode(\App\Support\QrCode::png($booking->checkinUrl())) }}" alt="Check-in QR code" class="mx-auto w-52 h-52">
            <p class="font-mono text-2xl tracking-widest">{{ $booking->checkin_code }}</p>
            <p class="text-sm text-gray-600">Show this at the counter. Your timer starts here once you're checked in.</p>
        </div>

        <div data-section="playing" @class(['border-t pt-4 space-y-3', 'hidden' => $state !== 'playing'])>
            <p class="text-sm text-gray-600" data-timer-label>Time left</p>
            <p class="font-mono text-6xl font-semibold" data-timer role="timer">--:--</p>
            <p class="hidden rounded-md bg-amber-100 text-amber-900 font-medium py-2" data-warning role="alert">Almost time. Please get ready to finish.</p>
            <button type="button" class="text-sm text-indigo-600 underline" data-enable-sound>Turn on sound warning</button>
            <p class="text-xs text-gray-500">Keep this page open to be warned {{ config('booking.ending_soon_minutes') }} minutes before the end.</p>
        </div>

        <div data-section="over" @class(['border-t pt-4', 'hidden' => $state !== 'over'])>
            <p class="text-2xl font-semibold text-red-700">Time's up</p>
            <p class="text-sm text-gray-600">Thanks for playing!</p>
        </div>

        <div data-section="cancelled" @class(['border-t pt-4', 'hidden' => $state !== 'cancelled'])>
            <p class="text-lg font-semibold text-red-700">This booking is cancelled</p>
        </div>

        <a href="{{ route('public.venue', $tenant->slug) }}" class="block text-indigo-600 text-sm">Book another time</a>
    </div>

    @vite('resources/js/ticket.js')
</x-public-layout>
