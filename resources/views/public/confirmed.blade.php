<x-public-layout :title="'Booked · ' . $tenant->name">
    <div class="bg-white p-6 rounded-lg shadow-sm space-y-2">
        <h1 class="text-xl font-semibold text-green-700">You're booked!</h1>
        <p>{{ $tenant->name }} · {{ $booking->court->name }}</p>
        <p>{{ $booking->starts_at->format('l, j F · g:i A') }} – {{ $booking->ends_at->format('g:i A') }}</p>
        @if ($booking->payment_status === 'paid')
            <p>Paid: RM {{ number_format($booking->total_cents / 100, 2) }} <span class="text-green-700">✓</span></p>
        @else
            <p>Total: RM {{ number_format($booking->total_cents / 100, 2) }} (pay at the venue)</p>
        @endif
        <div class="border-t pt-4 text-center">
            <img src="data:image/png;base64,{{ base64_encode(\App\Support\QrCode::png($booking->checkinUrl())) }}" alt="Check-in QR code" class="mx-auto w-52 h-52">
            <p class="font-mono text-lg tracking-widest">{{ $booking->checkin_code }}</p>
            <p class="text-sm text-gray-600">Show this at the counter when you arrive. Take a screenshot to keep it.</p>
            <a href="{{ $booking->ticketUrl() }}" class="mt-3 inline-block rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white">Open my ticket &amp; timer</a>
        </div>
        <a href="{{ route('public.venue', $tenant->slug) }}" class="text-indigo-600 text-sm">Book another time</a>
    </div>
</x-public-layout>
