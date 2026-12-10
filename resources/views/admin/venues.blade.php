<x-app-layout>
    <x-slot name="title">All venues</x-slot>
    <x-slot name="actions"><button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#add-venue"><i class="bi bi-plus-lg me-1"></i>Add venue</button></x-slot>

    <div class="row g-2">
        <div class="col-4"><x-stat label="Venues" :value="$stats['venues']" icon="building" /></div>
        <div class="col-4"><x-stat label="Paying" :value="$stats['active']" icon="cash-coin" color="success" /></div>
        <div class="col-4"><x-stat label="On trial" :value="$stats['trialing']" icon="hourglass-split" color="warning" /></div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-hover">
                <thead><tr><th>Venue</th><th>Plan</th><th>Status</th><th>Courts</th><th>Bookings</th><th></th></tr></thead>
                <tbody>
                @foreach ($tenants as $t)
                    <tr>
                        <td><a href="{{ route('admin.venues.show', $t) }}">{{ $t->name }}</a><div class="small text-secondary">{{ $t->slug }}</div></td>
                        <td>{{ ucfirst($t->plan) }}</td>
                        <td>{{ ucfirst($t->subscription_status) }}@if ($t->subscription_status === 'trialing' && $t->trial_ends_at)<div class="small text-secondary">ends {{ $t->trial_ends_at->toFormattedDateString() }}</div>@endif</td>
                        <td>{{ $t->courts_count }}</td>
                        <td>{{ $t->bookings_count }}</td>
                        <td>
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

    <div class="modal fade" id="add-venue" tabindex="-1" aria-labelledby="add-venue-title" aria-hidden="true" @if ($errors->any()) data-show @endif>
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.venues.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5" id="add-venue-title">Add a venue</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><x-field name="venue_name" label="Company or venue name" :value="old('venue_name')" required /></div>
                    <div class="mb-2"><x-field name="name" label="Owner's name" :value="old('name')" required /></div>
                    <div class="mb-2"><x-field name="email" label="Owner's email" type="email" :value="old('email')" required /></div>
                    <label for="plan" class="form-label mb-1">Plan</label>
                    <select id="plan" name="plan" class="form-select form-select-sm">
                        @foreach ($plans as $key => $p)<option value="{{ $key }}" @selected(old('plan', 'starter') === $key)>{{ $p['label'] }} (RM {{ $p['price_myr'] }}/mo)</option>@endforeach
                    </select>
                    <p class="small text-secondary mt-2 mb-0">The owner gets an email to choose a password. They start on a free trial.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary btn-sm">Create venue</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
