<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light" data-lte-color-mode="off">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ isset($title) ? strip_tags($title) . ' · ' : '' }}SetelCourt</title>
        @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    </head>
    <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
        <div class="app-wrapper">
            {{-- Phones only: the button that opens the sidebar --}}
            <nav class="app-header navbar bg-body d-lg-none">
                <div class="container-fluid justify-content-start">
                    <button type="button" class="btn btn-link text-body p-0 me-3" data-lte-toggle="sidebar" aria-label="Toggle menu"><i class="bi bi-list fs-4"></i></button>
                    <span class="fw-semibold">SetelCourt</span>
                </div>
            </nav>

            @include('layouts.sidebar')

            <main class="app-main">
                @if (session('impersonator_id'))
                    <div class="alert alert-warning rounded-0 mb-0 py-1 d-flex flex-wrap justify-content-center align-items-center gap-3">
                        <span>You are viewing as {{ auth()->user()->name }} ({{ auth()->user()->tenant?->name }}).</span>
                        <form method="POST" action="{{ route('impersonate.stop') }}">@csrf<button class="btn btn-link btn-sm p-0 fw-semibold">Return to admin</button></form>
                    </div>
                @endif

                <div class="app-content-header">
                    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h1 class="h4 mb-0">{{ $title ?? '' }}</h1>
                        {{ $actions ?? '' }}
                    </div>
                </div>

                <div class="app-content">
                    <div class="container-fluid">
                        @if (session('status'))
                            <div class="alert {{ $statusClass ?? 'alert-success' }} py-2">
                                {{ [
                                    'profile-updated' => 'Profile saved.',
                                    'password-updated' => 'Password updated.',
                                    'verification-link-sent' => 'A new verification link has been sent to your email address.',
                                ][session('status')] ?? session('status') }}
                            </div>
                        @endif

                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
