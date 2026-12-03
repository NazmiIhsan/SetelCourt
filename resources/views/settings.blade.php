<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Venue settings</h2></x-slot>
    <div class="py-8 max-w-xl mx-auto sm:px-6 lg:px-8">
        @if (session('status'))<div class="text-green-700 mb-4">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('settings.update') }}" class="bg-white p-6 shadow-sm sm:rounded-lg space-y-4">
            @csrf @method('PATCH')
            <div>
                <x-input-label for="name" value="Venue name" />
                <x-text-input id="name" name="name" class="block mt-1 w-full" :value="old('name', $tenant->name)" required />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="opens_at" value="Opens (hour, 0–23)" />
                    <x-text-input id="opens_at" name="opens_at" type="number" min="0" max="23" class="block mt-1 w-full" :value="old('opens_at', $tenant->opens_at)" required />
                    <x-input-error :messages="$errors->get('opens_at')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="closes_at" value="Closes (hour, 1–24)" />
                    <x-text-input id="closes_at" name="closes_at" type="number" min="1" max="24" class="block mt-1 w-full" :value="old('closes_at', $tenant->closes_at)" required />
                    <x-input-error :messages="$errors->get('closes_at')" class="mt-1" />
                </div>
            </div>
            <x-primary-button>Save</x-primary-button>
        </form>
    </div>
</x-app-layout>
