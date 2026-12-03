<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $tenant->name }}</h2>
            <a href="{{ route('admin.venues') }}" class="text-sm text-indigo-600">← All venues</a>
        </div>
    </x-slot>
    <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div class="text-green-700">{{ session('status') }}</div>@endif
        <x-input-error :messages="$errors->all()" />

        <div class="grid grid-cols-4 gap-4 text-center">
            <div class="bg-white p-4 shadow-sm sm:rounded-lg"><div class="text-2xl">RM {{ number_format($revenue / 100, 2) }}</div><div class="text-sm text-gray-500">Confirmed revenue</div></div>
            <div class="bg-white p-4 shadow-sm sm:rounded-lg"><div class="text-2xl">{{ $courts->count() }}</div><div class="text-sm text-gray-500">Courts</div></div>
            <div class="bg-white p-4 shadow-sm sm:rounded-lg"><div class="text-2xl">{{ ucfirst($tenant->subscription_status) }}</div><div class="text-sm text-gray-500">Status</div></div>
            <div class="bg-white p-4 shadow-sm sm:rounded-lg"><div class="text-2xl">{{ sprintf('%02d:00–%02d:00', $tenant->opens_at, $tenant->closes_at) }}</div><div class="text-sm text-gray-500">Hours</div></div>
        </div>

        <form method="POST" action="{{ route('admin.venues.plan', $tenant) }}" class="bg-white p-6 shadow-sm sm:rounded-lg flex gap-4 items-end">
            @csrf @method('PATCH')
            <div>
                <x-input-label for="plan" value="Plan" />
                <select id="plan" name="plan" class="block mt-1 border-gray-300 rounded-md">
                    @foreach ($plans as $key => $p)<option value="{{ $key }}" @selected($tenant->plan === $key)>{{ $p['label'] }} (RM {{ $p['price_myr'] }})</option>@endforeach
                </select>
            </div>
            <div>
                <x-input-label for="subscription_status" value="Status" />
                <select id="subscription_status" name="subscription_status" class="block mt-1 border-gray-300 rounded-md">
                    @foreach (['trialing', 'active', 'past_due', 'canceled'] as $st)<option value="{{ $st }}" @selected($tenant->subscription_status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>@endforeach
                </select>
            </div>
            <x-primary-button>Save</x-primary-button>
            <a class="text-sm text-indigo-600 ml-auto" href="{{ route('public.venue', $tenant->slug) }}">Public page →</a>
        </form>

        <div class="bg-white shadow-sm sm:rounded-lg">
            <div class="p-4 font-medium border-b">Users</div>
            <div class="divide-y">
                @foreach ($users as $u)
                    <div class="p-4 flex justify-between items-center text-sm">
                        <div>{{ $u->name }} · {{ $u->email }} <span class="text-gray-400">{{ $u->roles->pluck('name')->join(', ') }}</span>@if ($u->disabled_at) <span class="text-red-600">disabled</span>@endif</div>
                        <form method="POST" action="{{ route('admin.users.impersonate', $u) }}">@csrf<button class="text-indigo-600">Login as</button></form>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6">
            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-4 font-medium border-b">Courts</div>
                <div class="divide-y text-sm">
                    @forelse ($courts as $c)<div class="p-4">{{ $c->name }} · RM {{ number_format($c->hourly_rate_cents / 100, 2) }}/hr</div>@empty<div class="p-4 text-gray-500">None</div>@endforelse
                </div>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-4 font-medium border-b">Recent bookings</div>
                <div class="divide-y text-sm">
                    @forelse ($recent as $b)<div class="p-4 {{ $b->status === 'cancelled' ? 'opacity-50' : '' }}">{{ $b->court->name }} · {{ $b->customer_name }}<div class="text-gray-500">{{ $b->starts_at->format('D j M, H:i') }} · RM {{ number_format($b->total_cents / 100, 2) }} · {{ $b->status }}</div></div>@empty<div class="p-4 text-gray-500">None</div>@endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
