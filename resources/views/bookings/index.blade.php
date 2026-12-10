<x-app-layout>
    <x-slot name="title">Bookings</x-slot>

    <div class="card">
        <div class="card-header"><h3 class="card-title">New booking</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('bookings.store') }}" class="row g-2 align-items-start" onsubmit="this.querySelector('button').disabled = true">
                @csrf
                <div class="col-sm-6 col-lg">
                    <label for="court_id" class="form-label mb-1">Court</label>
                    <select id="court_id" name="court_id" class="form-select form-select-sm @error('court_id') is-invalid @enderror" required>
                        @foreach ($courts as $court)<option value="{{ $court->id }}">{{ $court->name }}</option>@endforeach
                    </select>
                    @error('court_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-sm-6 col-lg"><x-field name="customer_name" label="Customer name" :value="old('customer_name')" required /></div>
                <div class="col-sm-6 col-lg"><x-field name="starts_at" label="Start" type="datetime-local" :value="old('starts_at')" required /></div>
                <div class="col-sm-6 col-lg-2"><x-field name="hours" label="Hours" type="number" min="1" max="6" :value="old('hours', 1)" required /></div>
                <div class="col-lg-auto"><div class="form-label mb-1 d-none d-lg-block">&nbsp;</div><button class="btn btn-primary btn-sm">Book</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-hover">
                <thead><tr><th>When</th><th>Court</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr></thead>
                <tbody>
                @forelse ($bookings as $b)
                    <tr class="{{ $b->status === 'cancelled' ? 'opacity-50' : '' }}">
                        <td class="text-nowrap">{{ $b->starts_at->format('D j M, H:i') }}–{{ $b->ends_at->format('H:i') }}</td>
                        <td>{{ $b->court->name }}</td>
                        <td>{{ $b->customer_name }}</td>
                        <td class="text-nowrap">RM {{ number_format($b->total_cents / 100, 2) }}</td>
                        <td><span class="badge bg-{{ ['confirmed' => 'success', 'pending' => 'warning', 'cancelled' => 'secondary'][$b->status] ?? 'secondary' }}-lt">{{ $b->status === 'pending' ? 'awaiting payment' : $b->status }}</span>@if ($b->checked_in_at) <span class="badge bg-azure-lt">arrived</span>@endif</td>
                        <td>
                            @if ($b->status === 'confirmed' || $b->payment_status === 'refunded')
                                <span class="{{ $b->payment_status === 'paid' ? 'text-success' : 'text-warning-emphasis' }}">{{ $b->payment_status === 'unpaid' ? 'not paid yet' : $b->payment_status }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($b->status === 'confirmed')
                                <div class="d-flex justify-content-end gap-1">
                                    @if ($b->payment_status === 'unpaid')
                                        <form method="POST" action="{{ route('bookings.paid', $b) }}">@csrf @method('PATCH')<button class="btn btn-outline-success btn-sm text-nowrap">Mark paid</button></form>
                                    @endif
                                    <form method="POST" action="{{ route('bookings.destroy', $b) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Cancel</button></form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-secondary">No bookings yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
