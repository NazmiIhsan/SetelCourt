@extends('mail.layout')

@section('label', 'Welcome')
@section('title', $tenant->name . ' is ready')
@section('preview', 'Choose your password to get started')
@section('intro')
    Hi {{ $owner->name }}, your SetelCourt account for {{ $tenant->name }} has been set up. Choose a password to log in, add your courts and share your booking page with players. Your free trial runs until {{ $tenant->trial_ends_at->format('j F Y') }}.
@endsection
@section('button', 'Choose my password')
@section('url', $url)
@section('footer', 'This link works for 24 hours. After that, use "Forgot your password?" on the login page.')
