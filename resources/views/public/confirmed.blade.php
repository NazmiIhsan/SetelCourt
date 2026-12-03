<x-public-layout :title="'Booked · ' . $tenant->name">
    <div class="bg-white p-6 rounded-lg shadow-sm space-y-2">
        <h1 class="text-xl font-semibold text-green-700">You're booked!</h1>
        <p>{{ $tenant->name }} · {{ $booking->court->name }}</p>
        <p>{{ $booking->starts_at->format('l, j F · g:i A') }} – {{ $booking->ends_at->format('g:i A') }}</p>
        <p>Total: RM {{ number_format($booking->total_cents / 100, 2) }} (pay at the venue)</p>
        <a href="{{ route('public.venue', $tenant->slug) }}" class="text-indigo-600 text-sm">Book another time</a>
    </div>
</x-public-layout>
