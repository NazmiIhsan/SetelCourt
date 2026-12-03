<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Users</h2></x-slot>
    <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div class="text-green-700">{{ session('status') }}</div>@endif
        <x-input-error :messages="$errors->get('user')" />
        <form method="GET" class="flex gap-2">
            <x-text-input name="q" :value="$q" placeholder="Search name or email" class="w-72" />
            <x-primary-button>Search</x-primary-button>
        </form>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-gray-500 border-b"><tr><th class="p-3 text-left">User</th><th class="p-3 text-left">Venue</th><th class="p-3 text-left">Role</th><th class="p-3 text-left">Status</th><th class="p-3"></th></tr></thead>
                <tbody class="divide-y">
                @foreach ($users as $u)
                    <tr>
                        <td class="p-3">{{ $u->name }}<div class="text-xs text-gray-400">{{ $u->email }}</div></td>
                        <td class="p-3">{{ $u->tenant?->name ?? '—' }}</td>
                        <td class="p-3">{{ $u->roles->pluck('name')->join(', ') ?: '—' }}</td>
                        <td class="p-3">{!! $u->disabled_at ? '<span class="text-red-600">Disabled</span>' : 'Active' !!}</td>
                        <td class="p-3">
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
