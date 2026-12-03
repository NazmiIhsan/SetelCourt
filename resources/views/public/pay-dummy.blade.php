<x-public-layout :title="'Checkout · ' . $tenant->name">
    <div class="bg-amber-100 text-amber-900 text-sm px-4 py-2 rounded-lg text-center font-medium">TEST MODE · this is a fake checkout, no real money moves</div>
    <div class="bg-white p-6 rounded-lg shadow-sm space-y-4">
        <h1 class="text-xl font-semibold">Checkout</h1>
        <div class="text-sm text-gray-700 space-y-1">
            <div>{{ $tenant->name }} · {{ $booking->court->name }}</div>
            <div>{{ $booking->starts_at->format('l, j F · g:i A') }} – {{ $booking->ends_at->format('g:i A') }}</div>
            <div>{{ $booking->customer_name }}</div>
        </div>
        <div class="text-3xl">RM {{ number_format($booking->total_cents / 100, 2) }}</div>
        <p class="text-xs text-gray-500">Slot held until {{ $booking->hold_expires_at->format('g:i A') }}.</p>

        <form method="POST" action="{{ route('pay.dummy.complete', $booking->payment_ref) }}" class="space-y-2">
            @csrf
            <button name="outcome" value="pay" class="w-full bg-indigo-600 text-white rounded-md py-2 font-medium">Pay RM {{ number_format($booking->total_cents / 100, 2) }}</button>
            <button name="outcome" value="fail" class="w-full border border-gray-300 rounded-md py-2 text-sm">Simulate a failed payment</button>
            <button name="outcome" value="cancel" class="w-full text-sm text-gray-500 py-1">Cancel</button>
        </form>
    </div>
</x-public-layout>
