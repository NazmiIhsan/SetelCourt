<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-lg text-gray-800 leading-tight">{{ $tenant?->name ?? __('Dashboard') }}</h2></x-slot>

    <div class="py-4 max-w-6xl mx-auto px-3 sm:px-4 space-y-3">
    @if (! $tenant)
        <div class="bg-white p-4 shadow-sm sm:rounded-lg text-gray-600">This account isn't linked to a venue yet.</div>
    @else
        @if (! is_null($trialDaysLeft))
            <div class="bg-indigo-50 text-indigo-900 px-4 py-3 sm:rounded-lg flex justify-between items-center text-sm">
                <span>Free trial: {{ $trialDaysLeft }} {{ Str::plural('day', $trialDaysLeft) }} left.</span>
                <a href="{{ route('billing') }}" class="font-medium underline">Choose a plan</a>
            </div>
        @endif

        @if ($courts->isEmpty())
            <div class="bg-white p-4 shadow-sm sm:rounded-lg space-y-3">
                <div class="font-semibold">Get started</div>
                <ol class="text-sm text-gray-700 space-y-1 list-decimal list-inside">
                    <li><a class="text-indigo-600 underline" href="{{ route('courts.index') }}">Add your courts</a> and hourly rates</li>
                    <li><a class="text-indigo-600 underline" href="{{ route('settings.edit') }}">Set your opening hours</a></li>
                    <li>Share your booking page with players</li>
                </ol>
            </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white p-3 shadow-sm sm:rounded-lg"><div class="text-sm text-gray-500">Today's bookings</div><div class="text-lg mt-1">{{ $todays->count() }}</div></div>
            <div class="bg-white p-3 shadow-sm sm:rounded-lg"><div class="text-sm text-gray-500">Court usage today</div><div class="text-lg mt-1">{{ $utilization }}%</div></div>
            <div class="bg-white p-3 shadow-sm sm:rounded-lg"><div class="text-sm text-gray-500">Upcoming bookings</div><div class="text-lg mt-1">{{ $upcomingCount }}</div></div>
            <div class="bg-white p-3 shadow-sm sm:rounded-lg"><div class="text-sm text-gray-500">Revenue today</div><div class="text-lg mt-1">RM {{ number_format($revenueToday / 100, 2) }}</div></div>
            <div class="bg-white p-3 shadow-sm sm:rounded-lg col-span-1 lg:col-span-2"><div class="text-sm text-gray-500">Revenue this week</div><div class="text-lg mt-1">RM {{ number_format($revenueWeek / 100, 2) }}</div></div>
            <div class="bg-white p-3 shadow-sm sm:rounded-lg col-span-1 lg:col-span-2"><div class="text-sm text-gray-500">Revenue this month</div><div class="text-lg mt-1">RM {{ number_format($revenueMonth / 100, 2) }}</div><div class="text-xs text-gray-500 mt-1">RM {{ number_format($receivedMonth / 100, 2) }} received so far</div></div>
        </div>

        <div class="grid lg:grid-cols-3 gap-3">
            <div class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg">
                <div class="p-3 border-b flex justify-between items-center">
                    <div class="font-medium">Today · {{ today()->format('l, j F') }}</div>
                    <a href="{{ route('bookings.index') }}" class="text-sm text-indigo-600">Manage bookings</a>
                </div>
                <div class="divide-y text-sm">
                    @forelse ($todays as $b)
                        <div class="p-3 flex justify-between">
                            <div>{{ $b->starts_at->format('g:i A') }}–{{ $b->ends_at->format('g:i A') }} · {{ $b->court->name }}</div>
                            <div class="text-gray-600">{{ $b->customer_name }} @if ($b->source === 'online')<span class="text-xs bg-indigo-100 text-indigo-700 rounded px-1">online</span>@endif</div>
                        </div>
                    @empty
                        <div class="p-3 text-gray-500">No bookings today.</div>
                    @endforelse
                </div>
            </div>

            <div class="space-y-3">
                <div class="bg-white p-3 shadow-sm sm:rounded-lg">
                    <div class="font-medium mb-3">Next 7 days</div>
                    <div class="space-y-2">
                        @foreach ($week as $d)
                            <div class="flex items-center gap-2 text-xs">
                                <div class="w-14 text-gray-500">{{ $d['day']->isToday() ? 'Today' : $d['day']->format('D j') }}</div>
                                <div class="flex-1 bg-gray-100 rounded h-3"><div class="bg-indigo-500 h-3 rounded" style="width: {{ $d['count'] / $weekMax * 100 }}%"></div></div>
                                <div class="w-4 text-right">{{ $d['count'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white p-3 shadow-sm sm:rounded-lg text-sm space-y-2">
                    <div class="font-medium">Your booking page</div>
                    <input readonly value="{{ route('public.venue', $tenant->slug) }}" onclick="this.select()" class="w-full text-xs border-gray-300 rounded-md">
                    <a class="text-indigo-600" href="{{ route('public.venue', $tenant->slug) }}">Open page →</a>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg">
                    <div class="p-3 font-medium border-b">Latest online bookings</div>
                    <div class="divide-y text-sm">
                        @forelse ($recentOnline as $b)
                            <div class="px-3 py-1.5">{{ $b->customer_name }}<div class="text-gray-500 text-xs">{{ $b->court->name }} · {{ $b->starts_at->format('D j M, g:i A') }}</div></div>
                        @empty
                            <div class="px-3 py-1.5 text-gray-500">None yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
    </div>
</x-app-layout>
