@extends('mail.layout', ['isCancellation' => true])

@section('accent', '#dc2626')
@section('label', 'Booking cancelled')
@section('title', 'Your booking was cancelled')
@section('preview', $booking->court->name . ', ' . $booking->starts_at->format('D j M, g:i A'))
@section('intro')
    Hi {{ $booking->customer_name }}, the venue has cancelled this booking. Please contact them if this is unexpected.
@endsection
@section('button', 'Pick a new time')
@section('url', route('public.venue', $booking->tenant->slug))
