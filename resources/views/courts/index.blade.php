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

    <div class="card">
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th class="ps-3">Court</th><th>Rate per hour</th><th></th></tr></thead>
                <tbody>
                @forelse ($courts as $court)
                    <tr>
                        <td class="ps-3">{{ $court->name }}</td>
                        <td>RM {{ number_format($court->hourly_rate_cents / 100, 2) }}</td>
                        <td class="text-end pe-3">
                            <form method="POST" action="{{ route('courts.destroy', $court) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Remove</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="ps-3 text-secondary">No courts yet. Add your first court above.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
