<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ isset($title) ? strip_tags($title) . ' · ' : '' }}SetelCourt</title>
        @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    </head>
    <body class="layout-fluid" @if (auth()->user()->hasAnyRole(['super_admin', 'tenant_owner', 'staff'])) data-live-url="{{ route('checkin.live') }}" @endif>
        <div class="page">
            @include('layouts.sidebar')

            <div class="page-wrapper">
                @if (session('impersonator_id'))
                    <div class="alert alert-warning rounded-0 mb-0 py-1 d-flex flex-row flex-wrap justify-content-center align-items-center gap-3">
                        <span>You are viewing as {{ auth()->user()->name }} ({{ auth()->user()->tenant?->name }}).</span>
                        <form method="POST" action="{{ route('impersonate.stop') }}">@csrf<button class="btn btn-link btn-sm p-0 fw-semibold">Return to admin</button></form>
                    </div>
                @endif

                <div class="page-header">
                    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h1 class="page-title">{{ $title ?? '' }}</h1>
                        {{ $actions ?? '' }}
                    </div>
                </div>

                <main class="page-body">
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
                </main>
            </div>
        </div>

        <div id="court-alerts" class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080; max-width: 24rem" aria-live="assertive"></div>
    </body>
</html>
