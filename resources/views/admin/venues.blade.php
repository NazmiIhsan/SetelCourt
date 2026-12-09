<x-app-layout>
    <x-slot name="title">All venues</x-slot>

    <div class="row g-2">
        <div class="col-4"><x-stat label="Venues" :value="$stats['venues']" icon="building" /></div>
        <div class="col-4"><x-stat label="Paying" :value="$stats['active']" icon="cash-coin" color="success" /></div>
        <div class="col-4"><x-stat label="On trial" :value="$stats['trialing']" icon="hourglass-split" color="warning" /></div>
    </div>

    <div class="card">
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th class="ps-3">Venue</th><th>Plan</th><th>Status</th><th>Courts</th><th>Bookings</th><th></th></tr></thead>
                <tbody>
                @foreach ($tenants as $t)
                    <tr>
                        <td class="ps-3"><a href="{{ route('admin.venues.show', $t) }}">{{ $t->name }}</a><div class="small text-secondary">{{ $t->slug }}</div></td>
                        <td>{{ ucfirst($t->plan) }}</td>
                        <td>{{ ucfirst($t->subscription_status) }}@if ($t->subscription_status === 'trialing' && $t->trial_ends_at)<div class="small text-secondary">ends {{ $t->trial_ends_at->toFormattedDateString() }}</div>@endif</td>
                        <td>{{ $t->courts_count }}</td>
                        <td>{{ $t->bookings_count }}</td>
                        <td class="pe-3">
                            <form method="POST" action="{{ route('admin.venues.update', $t) }}" class="d-flex justify-content-end gap-1">
                                @csrf @method('PATCH')
                                <button name="action" value="extend_trial" class="btn btn-outline-primary btn-sm text-nowrap">Extend trial</button>
                                @if ($t->subscription_status === 'canceled')
                                    <button name="action" value="reactivate" class="btn btn-outline-success btn-sm">Reactivate</button>
                                @else
                                    <button name="action" value="suspend" class="btn btn-outline-danger btn-sm" onclick="return confirm(@js('Suspend ' . $t->name . '?'))">Suspend</button>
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
