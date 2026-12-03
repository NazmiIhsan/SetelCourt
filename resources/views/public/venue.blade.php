<x-public-layout :title="$tenant->name">
    <h1 class="text-2xl font-semibold">{{ $tenant->name }}</h1>

    @if (! $open)
        <div class="bg-white p-6 rounded-lg shadow-sm text-gray-600">This venue isn't taking online bookings right now.</div>
    @elseif ($courts->isEmpty())
        <div class="bg-white p-6 rounded-lg shadow-sm text-gray-600">No courts available yet.</div>
    @else
        <form method="GET" class="bg-white p-6 rounded-lg shadow-sm grid grid-cols-2 gap-4">
            <div>
                <x-input-label for="court" value="Court" />
                <select id="court" name="court" class="block mt-1 w-full border-gray-300 rounded-md" onchange="this.form.submit()">
                    @foreach ($courts as $c)
                        <option value="{{ $c->id }}" @selected($court->id === $c->id)>{{ $c->name }} · RM {{ number_format($c->hourly_rate_cents / 100, 2) }}/hr</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="date" value="Date" />
                <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays($maxDays)->toDateString() }}" class="block mt-1 w-full border-gray-300 rounded-md" onchange="this.form.submit()">
            </div>
        </form>

        <form method="POST" action="{{ route('public.book', $tenant->slug) }}" class="bg-white p-6 rounded-lg shadow-sm space-y-4">
            @csrf
            <input type="hidden" name="court_id" value="{{ $court->id }}">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">

            <div class="font-medium">{{ $date->format('l, j F') }}</div>
            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                @foreach ($slots as $slot)
                    <label class="text-center text-sm border rounded-md py-2 {{ $slot['free'] ? 'cursor-pointer hover:bg-indigo-50 has-[:checked]:bg-indigo-600 has-[:checked]:text-white' : 'bg-gray-100 text-gray-400 line-through' }}">
                        <input type="radio" name="hour" value="{{ $slot['hour'] }}" class="sr-only" @disabled(! $slot['free']) @checked((int) old('hour') === $slot['hour']) required>
                        {{ $slot['label'] }}
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('hour')" />
            <x-input-error :messages="$errors->get('date')" />

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="customer_name" value="Your name" />
                    <x-text-input id="customer_name" name="customer_name" class="block mt-1 w-full" :value="old('customer_name')" required />
                    <x-input-error :messages="$errors->get('customer_name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="customer_phone" value="Phone" />
                    <x-text-input id="customer_phone" name="customer_phone" type="tel" class="block mt-1 w-full" :value="old('customer_phone')" required />
                    <x-input-error :messages="$errors->get('customer_phone')" class="mt-1" />
                </div>
                <div class="col-span-2">
                    <x-input-label for="customer_email" value="Email (optional, for your confirmation)" />
                    <x-text-input id="customer_email" name="customer_email" type="email" class="block mt-1 w-full" :value="old('customer_email')" />
                    <x-input-error :messages="$errors->get('customer_email')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="hours" value="Hours" />
                    <select id="hours" name="hours" class="block mt-1 w-full border-gray-300 rounded-md">
                        @for ($i = 1; $i <= config('booking.max_hours'); $i++)<option value="{{ $i }}" @selected((int) old('hours', 1) === $i)>{{ $i }}</option>@endfor
                    </select>
                    <x-input-error :messages="$errors->get('hours')" class="mt-1" />
                </div>
            </div>
            <x-input-error :messages="$errors->get('court_id')" />
            <x-primary-button>Book now</x-primary-button>
            @if ($online)
                <p class="text-xs text-gray-500">You'll pay securely on the next step. Your slot is held for {{ config('payments.hold_minutes') }} minutes.@if ($testMode) <strong>Test mode: no real money.</strong>@endif</p>
            @else
                <p class="text-xs text-gray-500">Pay at the venue.</p>
            @endif
        </form>
    @endif
</x-public-layout>
