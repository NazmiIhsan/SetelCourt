<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-lg text-gray-800 leading-tight">Users</h2></x-slot>
    <div class="py-4 max-w-6xl mx-auto px-3 sm:px-4 space-y-3">
        @if (session('status'))<div class="text-green-700">{{ session('status') }}</div>@endif
        <x-input-error :messages="$errors->get('user')" />
        <form method="GET" class="flex gap-2">
            <x-text-input name="q" :value="$q" placeholder="Search name or email" class="w-72" />
            <x-primary-button>Search</x-primary-button>
        </form>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-gray-500 border-b"><tr><th class="px-3 py-1.5 text-left">User</th><th class="px-3 py-1.5 text-left">Venue</th><th class="px-3 py-1.5 text-left">Role</th><th class="px-3 py-1.5 text-left">Status</th><th class="px-3 py-1.5"></th></tr></thead>
                <tbody class="divide-y">
                @foreach ($users as $u)
                    <tr>
                        <td class="px-3 py-1.5">{{ $u->name }}<div class="text-xs text-gray-400">{{ $u->email }}</div></td>
                        <td class="px-3 py-1.5">{{ $u->tenant?->name ?? '—' }}</td>
                        <td class="px-3 py-1.5">{{ $u->roles->pluck('name')->join(', ') ?: '—' }}</td>
                        <td class="px-3 py-1.5">{!! $u->disabled_at ? '<span class="text-red-600">Disabled</span>' : 'Active' !!}</td>
                        <td class="px-3 py-1.5">
                            <div class="flex gap-3 justify-end">
                                @if ($u->tenant_id && ! $u->disabled_at && ! $u->hasRole('super_admin'))
                                    <form method="POST" action="{{ route('admin.users.impersonate', $u) }}">@csrf<button class="text-indigo-600">Login as</button></form>
                                @endif
                                <form method="POST" action="{{ route('admin.users.reset', $u) }}">@csrf<button class="text-gray-600">Send reset link</button></form>
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf @method('PATCH')<button class="{{ $u->disabled_at ? 'text-green-700' : 'text-red-600' }}">{{ $u->disabled_at ? 'Enable' : 'Disable' }}</button></form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
