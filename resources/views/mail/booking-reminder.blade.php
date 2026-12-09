@extends('mail.layout', ['showQr' => true])

@section('accent', '#0b1f3a')
@section('label', 'Reminder')
@section('title', 'Your game is coming up')
@section('preview', $booking->court->name . ', ' . $booking->starts_at->format('D j M, g:i A'))
@section('intro')
    Hi {{ $booking->customer_name }}, just a reminder of your booking. Bring your racket and court shoes.
@endsection
@section('button', 'Open my ticket')
@section('url', $booking->ticketUrl())
