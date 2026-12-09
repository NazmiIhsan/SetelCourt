<x-app-layout>
    <x-slot name="title">All bookings</x-slot>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <div class="col-md"><input name="q" value="{{ $q }}" placeholder="Customer name or phone" aria-label="Customer name or phone" class="form-control form-control-sm"></div>
                <div class="col-md-3">
                    <select name="venue" class="form-select form-select-sm" aria-label="Venue">
                        <option value="">All venues</option>
                        @foreach ($venues as $v)<option value="{{ $v->id }}" @selected((string) request('venue') === (string) $v->id)>{{ $v->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm" aria-label="Status">
                        <option value="">Any status</option>
                        @foreach (['confirmed', 'cancelled'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-auto"><button class="btn btn-primary btn-sm">Filter</button></div>
            </form>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th class="ps-3">When</th><th>Venue</th><th>Court</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th>Source</th><th></th></tr></thead>
                <tbody>
                @forelse ($bookings as $b)
                    <tr class="{{ $b->status === 'cancelled' ? 'opacity-50' : '' }}">
                        <td class="ps-3 text-nowrap">{{ $b->starts_at->format('D j M Y, H:i') }}–{{ $b->ends_at->format('H:i') }}</td>
                        <td>{{ $b->tenant->name }}</td>
                        <td>{{ $b->court->name }}</td>
                        <td>{{ $b->customer_name }}<div class="small text-secondary">{{ $b->customer_phone }}</div></td>
                        <td class="text-nowrap">RM {{ number_format($b->total_cents / 100, 2) }}</td>
                        <td>{{ $b->status }}</td>
                        <td>{{ $b->payment_status }}</td>
                        <td>{{ $b->source }}</td>
                        <td class="text-end pe-3">
                            @if ($b->status === 'confirmed')
                                <form method="POST" action="{{ route('admin.bookings.cancel', $b->id) }}" onsubmit="return confirm('Cancel this booking?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Cancel</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="ps-3 text-secondary">No bookings match.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
