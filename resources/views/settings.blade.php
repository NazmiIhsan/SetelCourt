<x-app-layout>
    <x-slot name="title">Venue settings</x-slot>

    <form method="POST" action="{{ route('settings.update') }}" class="card">
        @csrf @method('PATCH')
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-6"><x-field name="name" label="Venue name" :value="old('name', $tenant->name)" required /></div>
                <div class="col-6 col-md-3"><x-field name="opens_at" label="Opens (hour, 0–23)" type="number" min="0" max="23" :value="old('opens_at', $tenant->opens_at)" required /></div>
                <div class="col-6 col-md-3"><x-field name="closes_at" label="Closes (hour, 1–24)" type="number" min="1" max="24" :value="old('closes_at', $tenant->closes_at)" required /></div>
            </div>
        </div>
        <div class="card-footer"><button class="btn btn-primary btn-sm">Save</button></div>
    </form>
</x-app-layout>
