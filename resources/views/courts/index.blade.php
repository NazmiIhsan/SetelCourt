<x-app-layout>
    <x-slot name="title">Courts</x-slot>
    @if (auth()->user()->tenant)
        <x-slot name="actions"><a class="btn btn-outline-primary btn-sm" href="{{ route('public.venue', auth()->user()->tenant->slug) }}"><i class="bi bi-box-arrow-up-right"></i> Player booking page</a></x-slot>
    @endif

    <div class="card">
        <div class="card-header"><h3 class="card-title">Add a court</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('courts.store') }}" class="row g-2 align-items-start">
                @csrf
                <div class="col-md"><x-field name="name" label="Court name" :value="old('name')" required /></div>
                <div class="col-md-3"><x-field name="hourly_rate" label="Rate per hour (RM)" type="number" step="0.01" min="0" :value="old('hourly_rate')" required /></div>
                <div class="col-md-auto"><div class="form-label mb-1 d-none d-md-block">&nbsp;</div><button class="btn btn-primary btn-sm">Add court</button></div>
            </form>
        </div>
    </div>

    @php($hours = range(0, 24))
    @forelse ($courts as $court)
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ $court->name }}</h3>
                <div class="card-actions d-flex gap-2 align-items-center">
                    <form method="POST" action="{{ route('courts.update', $court) }}" class="d-flex gap-1 align-items-center">
                        @csrf @method('PATCH')
                        <span class="text-secondary small">Normal rate RM</span>
                        <input name="hourly_rate" type="number" step="0.01" min="0" value="{{ number_format($court->hourly_rate_cents / 100, 2, '.', '') }}" class="form-control form-control-sm" style="width:90px">
                        <button class="btn btn-outline-primary btn-sm">Save</button>
                    </form>
                    <form method="POST" action="{{ route('courts.destroy', $court) }}" onsubmit="return confirm('Remove {{ $court->name }}?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Remove</button></form>
                </div>
            </div>
            <div class="card-body">
                <div class="text-secondary small mb-2">Special prices (anything not covered uses the normal rate; if two rules overlap, the newest one wins)</div>
                @forelse ($court->rates as $rate)
                    <div class="d-flex justify-content-between align-items-center border rounded px-3 py-2 mb-2">
                        <div>
                            <strong>RM {{ number_format($rate->rate_cents / 100, 2) }}/hr</strong>
                            <span class="text-secondary">· {{ $rate->daysLabel() }} · {{ $rate->hoursLabel() }}@if ($rate->label) · {{ $rate->label }}@endif</span>
                        </div>
                        <form method="POST" action="{{ route('court-rates.destroy', $rate) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Remove price rule"><i class="bi bi-trash"></i></button></form>
                    </div>
                @empty
                    <div class="text-secondary mb-2">No special prices yet. This court is always RM {{ number_format($court->hourly_rate_cents / 100, 2) }}/hr.</div>
                @endforelse

                <details @if ($errors->has('days') || $errors->has('end_hour') || $errors->has('rate')) open @endif>
                <summary class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg"></i> Add a price rule</summary>
                <form method="POST" action="{{ route('court-rates.store') }}" class="border rounded p-3 mt-2">
                    @csrf
                    <input type="hidden" name="court_id" value="{{ $court->id }}">
                    <div class="mb-2">
                        <div class="form-label">Days</div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            @foreach (\App\Models\CourtRate::DAY_NAMES as $n => $name)
                                <label class="form-check form-check-inline m-0"><input class="form-check-input" type="checkbox" name="days[]" value="{{ $n }}"><span class="form-check-label">{{ $name }}</span></label>
                            @endforeach
                            <button type="button" class="btn btn-sm btn-link" onclick="const d=[1,2,3,4,5];this.closest('form').querySelectorAll('input[name=\'days[]\']').forEach(c=>c.checked=d.includes(+c.value))">Weekdays</button>
                            <button type="button" class="btn btn-sm btn-link" onclick="const d=[6,7];this.closest('form').querySelectorAll('input[name=\'days[]\']').forEach(c=>c.checked=d.includes(+c.value))">Weekend</button>
                            <button type="button" class="btn btn-sm btn-link" onclick="const d=[1,2,3,4,5,6,7];this.closest('form').querySelectorAll('input[name=\'days[]\']').forEach(c=>c.checked=d.includes(+c.value))">Every day</button>
                        </div>
                        @error('days')<div class="text-danger small">Pick at least one day.</div>@enderror
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-2">
                            <label class="form-label">From</label>
                            <select name="start_hour" class="form-select form-select-sm">@foreach (range(0, 23) as $h)<option value="{{ $h }}" @selected($h === 18)>{{ now()->setTime($h, 0)->format('g A') }}</option>@endforeach</select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">Until</label>
                            <select name="end_hour" class="form-select form-select-sm">@foreach (range(1, 24) as $h)<option value="{{ $h }}" @selected($h === 24)>{{ now()->setTime($h % 24, 0)->format('g A') }}{{ $h === 24 ? ' (midnight)' : '' }}</option>@endforeach</select>
                        </div>
                        <div class="col-6 col-md-2"><label class="form-label">RM per hour</label><input name="rate" type="number" step="0.01" min="0" class="form-control form-control-sm" required></div>
                        <div class="col-6 col-md"><label class="form-label">Name (optional)</label><input name="label" class="form-control form-control-sm" maxlength="60" placeholder="e.g. Peak"></div>
                    </div>
                    @error('end_hour')<div class="text-danger small mt-1">"Until" must be later than "From".</div>@enderror
                    <label class="form-check mt-2"><input class="form-check-input" type="checkbox" name="all_courts" value="1"><span class="form-check-label">Apply to all my courts</span></label>
                    <div class="mt-2"><button class="btn btn-primary btn-sm">Add rule</button></div>
                </form>
                </details>
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body text-secondary">No courts yet. Add your first court above.</div></div>
    @endforelse
</x-app-layout>
