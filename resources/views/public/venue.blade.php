<x-public-layout :title="$tenant->name">
    <h1 class="text-2xl font-semibold">{{ $tenant->name }}</h1>

    @if (! $open)
        <div class="bg-white p-6 rounded-lg shadow-sm text-gray-600">This venue isn't taking online bookings right now.</div>
    @elseif ($courts->isEmpty())
        <div class="bg-white p-6 rounded-lg shadow-sm text-gray-600">No courts available yet.</div>
    @else
        <form method="GET" class="bg-white p-6 rounded-lg shadow-sm space-y-4">
            <fieldset>
                <legend class="text-sm font-medium text-gray-700 mb-2">Choose a court</legend>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach ($courts as $c)
                        <label class="group relative block cursor-pointer rounded-lg border border-gray-200 p-2 transition hover:border-indigo-400 hover:shadow-sm has-[:checked]:border-indigo-600 has-[:checked]:ring-2 has-[:checked]:ring-indigo-600 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-400">
                            <input type="radio" name="court" value="{{ $c->id }}" class="sr-only" @checked($court->id === $c->id) onchange="this.form.submit()">
                            <x-court-art class="w-full rounded-md" />
                            <span class="absolute right-3 top-3 hidden h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-white group-has-[:checked]:flex" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                            </span>
                            <span class="mt-2 block text-sm font-semibold">{{ $c->name }}</span>
                            @php($prices = $c->rates->pluck('rate_cents')->push($c->hourly_rate_cents))
                            <span class="block text-xs text-gray-600">@if ($prices->min() === $prices->max())RM {{ number_format($c->hourly_rate_cents / 100, 2) }}/hr @else RM {{ number_format($prices->min() / 100, 2) }} - {{ number_format($prices->max() / 100, 2) }}/hr @endif</span>
                            @php($free = $freeSlots[$c->id] ?? 0)
                            <span class="block text-xs {{ $free ? 'text-green-700' : 'text-red-600' }}">{{ $free ? $free . ' ' . Str::plural('hour', $free) . ' free' : 'Fully booked' }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <x-input-label for="date" value="Date" />
                <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays($maxDays)->toDateString() }}" class="block mt-1 w-full sm:w-64 border-gray-300 rounded-md" onchange="this.form.submit()">
            </div>
        </form>

        <form method="POST" action="{{ route('public.book', $tenant->slug) }}" @submit="busy = true" @pageshow.window="busy = false" class="bg-white p-6 rounded-lg shadow-sm space-y-4" x-data="{ busy: false, hours: {{ (int) old('hours', 1) }}, hour: {{ (int) old('hour', 0) }}, prices: @js(collect($slots)->pluck('price', 'hour')), total() { let t = 0; for (let i = 0; i < this.hours; i++) { t += this.prices[this.hour + i] ?? 0 } return t } }">
            @csrf
            <input type="hidden" name="court_id" value="{{ $court->id }}">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">

            <div class="font-medium">{{ $date->format('l, j F') }}</div>
            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                @foreach ($slots as $slot)
                    <label class="text-center text-sm border rounded-md py-2 {{ $slot['free'] ? 'cursor-pointer hover:bg-indigo-50 has-[:checked]:bg-indigo-600 has-[:checked]:text-white' : 'bg-gray-100 text-gray-400 line-through' }}">
                        <input type="radio" name="hour" value="{{ $slot['hour'] }}" class="sr-only" x-model.number="hour" @disabled(! $slot['free']) @checked((int) old('hour') === $slot['hour']) required>
                        {{ $slot['label'] }}
                        <span class="block text-xs opacity-70">RM {{ rtrim(rtrim(number_format($slot['price'] / 100, 2), '0'), '.') }}</span>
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
                <fieldset class="col-span-2">
                    <legend class="text-sm font-medium text-gray-700 mb-1">How long?</legend>
                    <div class="flex flex-wrap gap-2">
                        @for ($i = 1; $i <= config('booking.max_hours'); $i++)
                            <label class="cursor-pointer rounded-md border px-4 py-2 text-sm hover:bg-indigo-50 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-600 has-[:checked]:text-white">
                                <input type="radio" name="hours" value="{{ $i }}" class="sr-only" x-model.number="hours" @checked((int) old('hours', 1) === $i)>
                                {{ $i }} {{ Str::plural('hour', $i) }}
                            </label>
                        @endfor
                    </div>
                    <x-input-error :messages="$errors->get('hours')" class="mt-1" />
                </fieldset>
            </div>
            <x-input-error :messages="$errors->get('court_id')" />
            <div class="flex items-center justify-between gap-4">
                <x-primary-button x-bind:disabled="busy" class="disabled:opacity-50">Book now</x-primary-button>
                <div class="text-right"><div class="text-xs text-gray-500">Total</div><div class="text-lg font-semibold">RM <span x-text="hour ? (total() / 100).toFixed(2) : '--'">{{ number_format($court->hourly_rate_cents / 100, 2) }}</span></div></div>
            </div>
            @if ($online)
                <p class="text-xs text-gray-500">You'll pay securely on the next step. Your slot is held for {{ config('payments.hold_minutes') }} minutes.@if ($testMode) <strong>Test mode: no real money.</strong>@endif</p>
            @else
                <p class="text-xs text-gray-500">Pay at the venue.</p>
            @endif
        </form>
    @endif
</x-public-layout>
