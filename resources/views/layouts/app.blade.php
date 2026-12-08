<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="compact">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SetelCourt') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        @php($isAdmin = auth()->user()?->hasRole('super_admin'))

        <div class="min-h-screen bg-gray-100 {{ $isAdmin ? 'lg:flex' : '' }}" @if ($isAdmin) x-data="{ open: false }" @endif>
            @if ($isAdmin)
                @include('layouts.admin-sidebar')
            @else
                @if (session('impersonator_id'))
                    <div class="bg-amber-100 text-amber-900 text-sm px-4 py-1.5 flex justify-center gap-4">
                        <span>You are viewing as {{ auth()->user()->name }} ({{ auth()->user()->tenant?->name }}).</span>
                        <form method="POST" action="{{ route('impersonate.stop') }}">@csrf<button class="underline font-medium">Return to admin</button></form>
                    </div>
                @endif
                @include('layouts.navigation')
            @endif

            <div class="flex-1 min-w-0">
                <!-- Page Heading -->
                @isset($header)
                    <header class="bg-white border-b border-gray-200">
                        <div class="max-w-7xl mx-auto py-2.5 px-4 sm:px-6">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
