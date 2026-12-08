<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-lg text-gray-800 leading-tight">All venues</h2></x-slot>
    <div class="py-4 max-w-6xl mx-auto px-3 sm:px-4 space-y-3">
        @if (session('status'))<div class="text-green-700">{{ session('status') }}</div>@endif
        <div class="grid grid-cols-3 gap-3 text-center">
            <div class="bg-white p-3 shadow-sm sm:rounded-lg"><div class="text-lg">{{ $stats['venues'] }}</div><div class="text-sm text-gray-500">Venues</div></div>
            <div class="bg-white p-3 shadow-sm sm:rounded-lg"><div class="text-lg">{{ $stats['active'] }}</div><div class="text-sm text-gray-500">Paying</div></div>
            <div class="bg-white p-3 shadow-sm sm:rounded-lg"><div class="text-lg">{{ $stats['trialing'] }}</div><div class="text-sm text-gray-500">On trial</div></div>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-gray-500 border-b"><tr>
                    <th class="px-3 py-1.5 text-left">Venue</th><th class="px-3 py-1.5 text-left">Plan</th><th class="px-3 py-1.5 text-left">Status</th><th class="px-3 py-1.5 text-left">Courts</th><th class="px-3 py-1.5 text-left">Bookings</th><th class="px-3 py-1.5 text-left"></th>
                </tr></thead>
                <tbody class="divide-y">
                @foreach ($tenants as $t)
                    <tr>
                        <td class="px-3 py-1.5"><a class="text-indigo-600" href="{{ route('admin.venues.show', $t) }}">{{ $t->name }}</a><div class="text-xs text-gray-400">{{ $t->slug }}</div></td>
                        <td class="px-3 py-1.5">{{ ucfirst($t->plan) }}</td>
                        <td class="px-3 py-1.5">{{ ucfirst($t->subscription_status) }}@if ($t->subscription_status === 'trialing' && $t->trial_ends_at)<div class="text-xs text-gray-400">ends {{ $t->trial_ends_at->toFormattedDateString() }}</div>@endif</td>
                        <td class="px-3 py-1.5">{{ $t->courts_count }}</td>
                        <td class="px-3 py-1.5">{{ $t->bookings_count }}</td>
                        <td class="px-3 py-1.5">
                            <form method="POST" action="{{ route('admin.venues.update', $t) }}" class="flex gap-2">
                                @csrf @method('PATCH')
                                <button name="action" value="extend_trial" class="text-indigo-600">Extend trial</button>
                                @if ($t->subscription_status === 'canceled')
                                    <button name="action" value="reactivate" class="text-green-700">Reactivate</button>
                                @else
                                    <button name="action" value="suspend" class="text-red-600" onclick="return confirm('Suspend {{ $t->name }}?')">Suspend</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
