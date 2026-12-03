<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Courts</h2></x-slot>
    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div class="text-green-700">{{ session('status') }}</div>@endif
        @if (auth()->user()->tenant)
            <div class="text-sm text-gray-600">Your player booking page: <a class="text-indigo-600 underline" href="{{ route('public.venue', auth()->user()->tenant->slug) }}">{{ route('public.venue', auth()->user()->tenant->slug) }}</a></div>
        @endif
        <form method="POST" action="{{ route('courts.store') }}" class="bg-white p-6 shadow-sm sm:rounded-lg flex gap-4 items-end">
            @csrf
            <div class="flex-1">
                <x-input-label for="name" value="Court name" />
                <x-text-input id="name" name="name" class="block mt-1 w-full" :value="old('name')" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="hourly_rate" value="Rate per hour (RM)" />
                <x-text-input id="hourly_rate" name="hourly_rate" type="number" step="0.01" min="0" class="block mt-1 w-32" :value="old('hourly_rate')" required />
            </div>
            <x-primary-button>Add court</x-primary-button>
        </form>
        <div class="bg-white shadow-sm sm:rounded-lg divide-y">
            @forelse ($courts as $court)
                <div class="p-4 flex justify-between items-center">
                    <div>{{ $court->name }} <span class="text-gray-500">· RM {{ number_format($court->hourly_rate_cents / 100, 2) }}/hr</span></div>
                    <form method="POST" action="{{ route('courts.destroy', $court) }}">@csrf @method('DELETE')<button class="text-red-600 text-sm">Remove</button></form>
                </div>
            @empty
                <div class="p-4 text-gray-500">No courts yet. Add your first court above.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
