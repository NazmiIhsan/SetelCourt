<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Bookings</h2></x-slot>
    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div class="text-green-700">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('bookings.store') }}" class="bg-white p-6 shadow-sm sm:rounded-lg grid grid-cols-2 gap-4">
            @csrf
            <div>
                <x-input-label for="court_id" value="Court" />
                <select id="court_id" name="court_id" class="block mt-1 w-full border-gray-300 rounded-md" required>
                    @foreach ($courts as $court)<option value="{{ $court->id }}">{{ $court->name }}</option>@endforeach
                </select>
                <x-input-error :messages="$errors->get('court_id')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="customer_name" value="Customer name" />
                <x-text-input id="customer_name" name="customer_name" class="block mt-1 w-full" :value="old('customer_name')" required />
            </div>
            <div>
                <x-input-label for="starts_at" value="Start" />
                <x-text-input id="starts_at" name="starts_at" type="datetime-local" class="block mt-1 w-full" :value="old('starts_at')" required />
                <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="hours" value="Hours" />
                <x-text-input id="hours" name="hours" type="number" min="1" max="6" class="block mt-1 w-full" :value="old('hours', 1)" required />
            </div>
            <div class="col-span-2"><x-primary-button>Book</x-primary-button></div>
        </form>
        <div class="bg-white shadow-sm sm:rounded-lg divide-y">
            @forelse ($bookings as $b)
                <div class="p-4 flex justify-between items-center {{ $b->status === 'cancelled' ? 'opacity-50' : '' }}">
                    <div>
                        {{ $b->court->name }} · {{ $b->customer_name }}
                        <div class="text-sm text-gray-500">{{ $b->starts_at->format('D j M, H:i') }}–{{ $b->ends_at->format('H:i') }} · RM {{ number_format($b->total_cents / 100, 2) }} · {{ $b->status === 'pending' ? 'awaiting payment' : $b->status }}
                            @if ($b->status === 'confirmed' || $b->payment_status === 'refunded')
                                · <span class="{{ $b->payment_status === 'paid' ? 'text-green-700' : 'text-amber-700' }}">{{ $b->payment_status === 'unpaid' ? 'not paid yet' : $b->payment_status }}</span>
                            @endif
                        </div>
                    </div>
                    @if ($b->status === 'confirmed')
                        <div class="flex gap-3">
                            @if ($b->payment_status === 'unpaid')
                                <form method="POST" action="{{ route('bookings.paid', $b) }}">@csrf @method('PATCH')<button class="text-green-700 text-sm">Mark paid</button></form>
                            @endif
                            <form method="POST" action="{{ route('bookings.destroy', $b) }}">@csrf @method('DELETE')<button class="text-red-600 text-sm">Cancel</button></form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-4 text-gray-500">No bookings yet.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
