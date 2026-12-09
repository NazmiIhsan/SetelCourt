<x-app-layout>
    <x-slot name="title">{{ $tenant->name }}</x-slot>
    <x-slot name="actions">
        <div class="d-flex gap-1">
            <a href="{{ route('admin.venues') }}" class="btn btn-outline-secondary btn-sm">← All venues</a>
            <a href="{{ route('public.venue', $tenant->slug) }}" class="btn btn-outline-primary btn-sm">Public page</a>
        </div>
    </x-slot>

    @if ($errors->any())<div class="alert alert-danger py-2">{{ implode(' ', $errors->all()) }}</div>@endif

    <div class="row g-2">
        <div class="col-6 col-lg-3"><x-stat label="Confirmed revenue" :value="'RM ' . number_format($revenue / 100, 2)" icon="cash" color="success" /></div>
        <div class="col-6 col-lg-3"><x-stat label="Courts" :value="$courts->count()" icon="grid-1x2" /></div>
        <div class="col-6 col-lg-3"><x-stat label="Status" :value="ucfirst($tenant->subscription_status)" icon="toggle-on" color="info" /></div>
        <div class="col-6 col-lg-3"><x-stat label="Hours" :value="sprintf('%02d:00–%02d:00', $tenant->opens_at, $tenant->closes_at)" icon="clock" color="secondary" /></div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Subscription</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.venues.plan', $tenant) }}" class="row g-2 align-items-end">
                @csrf @method('PATCH')
                <div class="col-sm">
                    <label for="plan" class="form-label mb-1">Plan</label>
                    <select id="plan" name="plan" class="form-select form-select-sm">
                        @foreach ($plans as $key => $p)<option value="{{ $key }}" @selected($tenant->plan === $key)>{{ $p['label'] }} (RM {{ $p['price_myr'] }})</option>@endforeach
                    </select>
                </div>
                <div class="col-sm">
                    <label for="subscription_status" class="form-label mb-1">Status</label>
                    <select id="subscription_status" name="subscription_status" class="form-select form-select-sm">
                        @foreach (['trialing', 'active', 'past_due', 'canceled'] as $st)<option value="{{ $st }}" @selected($tenant->subscription_status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-auto"><button class="btn btn-primary btn-sm">Save</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Users</h3></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td class="ps-3">{{ $u->name }}@if ($u->disabled_at) <span class="badge text-bg-danger">disabled</span>@endif</td>
                        <td>{{ $u->email }}</td>
                        <td class="text-secondary">{{ $u->roles->pluck('name')->join(', ') }}</td>
                        <td class="text-end pe-3"><form method="POST" action="{{ route('admin.users.impersonate', $u) }}">@csrf<button class="btn btn-outline-primary btn-sm">Login as</button></form></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-2">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Courts</h3></div>
                <ul class="list-group list-group-flush">
                    @forelse ($courts as $c)<li class="list-group-item py-1">{{ $c->name }} · RM {{ number_format($c->hourly_rate_cents / 100, 2) }}/hr</li>@empty<li class="list-group-item py-1 text-secondary">None</li>@endforelse
                </ul>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Recent bookings</h3></div>
                <ul class="list-group list-group-flush">
                    @forelse ($recent as $b)<li class="list-group-item py-1 {{ $b->status === 'cancelled' ? 'opacity-50' : '' }}">{{ $b->court->name }} · {{ $b->customer_name }}<div class="small text-secondary">{{ $b->starts_at->format('D j M, H:i') }} · RM {{ number_format($b->total_cents / 100, 2) }} · {{ $b->status }}</div></li>@empty<li class="list-group-item py-1 text-secondary">None</li>@endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
