<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">All bookings</h2></x-slot>
    <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div class="text-green-700">{{ session('status') }}</div>@endif
        <form method="GET" class="flex gap-2 flex-wrap">
            <x-text-input name="q" :value="$q" placeholder="Customer name or phone" class="w-64" />
            <select name="venue" class="border-gray-300 rounded-md">
                <option value="">All venues</option>
                @foreach ($venues as $v)<option value="{{ $v->id }}" @selected((string) request('venue') === (string) $v->id)>{{ $v->name }}</option>@endforeach
            </select>
            <select name="status" class="border-gray-300 rounded-md">
                <option value="">Any status</option>
                @foreach (['confirmed', 'cancelled'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>@endforeach
            </select>
            <x-primary-button>Filter</x-primary-button>
        </form>
        <div class="bg-white shadow-sm sm:rounded-lg divide-y">
            @forelse ($bookings as $b)
                <div class="p-4 flex justify-between items-center text-sm {{ $b->status === 'cancelled' ? 'opacity-50' : '' }}">
                    <div>
                        <span class="text-gray-400">{{ $b->tenant->name }}</span> · {{ $b->court->name }} · {{ $b->customer_name }} {{ $b->customer_phone }}
                        <div class="text-gray-500">{{ $b->starts_at->format('D j M Y, H:i') }}–{{ $b->ends_at->format('H:i') }} · RM {{ number_format($b->total_cents / 100, 2) }} · {{ $b->status }} · {{ $b->payment_status }} · {{ $b->source }}</div>
                    </div>
                    @if ($b->status === 'confirmed')
                        <form method="POST" action="{{ route('admin.bookings.cancel', $b->id) }}" onsubmit="return confirm('Cancel this booking?')">@csrf @method('DELETE')<button class="text-red-600">Cancel</button></form>
                    @endif
                </div>
            @empty
                <div class="p-4 text-gray-500">No bookings match.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
