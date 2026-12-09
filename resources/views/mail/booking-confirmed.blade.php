@extends('mail.layout')

@section('label', 'Booking confirmed')
@section('title', 'See you on court!')
@section('preview', $booking->court->name . ', ' . $booking->starts_at->format('D j M, g:i A'))
@section('intro')
    Hi {{ $booking->customer_name }}, your court is booked. Here are the details.
@endsection
@section('button', 'Book another time')
@section('url', route('public.venue', $booking->tenant->slug))
