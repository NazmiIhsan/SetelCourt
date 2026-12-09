<x-app-layout>
    <x-slot name="title">Users</x-slot>

    @error('user')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror

    <div class="card">
        <div class="card-header">
            <form method="GET" class="input-group input-group-sm">
                <input name="q" value="{{ $q }}" placeholder="Search name or email" aria-label="Search name or email" class="form-control">
                <button class="btn btn-primary">Search</button>
            </form>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th class="ps-3">User</th><th>Venue</th><th>Role</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td class="ps-3">{{ $u->name }}<div class="small text-secondary">{{ $u->email }}</div></td>
                        <td>{{ $u->tenant?->name ?? '—' }}</td>
                        <td>{{ $u->roles->pluck('name')->join(', ') ?: '—' }}</td>
                        <td><span class="badge text-bg-{{ $u->disabled_at ? 'danger' : 'success' }}">{{ $u->disabled_at ? 'Disabled' : 'Active' }}</span></td>
                        <td class="pe-3">
                            <div class="d-flex justify-content-end gap-1">
                                @if ($u->tenant_id && ! $u->disabled_at && ! $u->hasRole('super_admin'))
                                    <form method="POST" action="{{ route('admin.users.impersonate', $u) }}">@csrf<button class="btn btn-outline-primary btn-sm text-nowrap">Login as</button></form>
                                @endif
                                <form method="POST" action="{{ route('admin.users.reset', $u) }}">@csrf<button class="btn btn-outline-secondary btn-sm text-nowrap">Send reset link</button></form>
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf @method('PATCH')<button class="btn btn-outline-{{ $u->disabled_at ? 'success' : 'danger' }} btn-sm">{{ $u->disabled_at ? 'Enable' : 'Disable' }}</button></form>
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
