@extends('mail.layout', ['showCustomer' => true])

@section('label', 'New online booking')
@section('title', $booking->customer_name . ' booked ' . $booking->court->name)
@section('preview', $booking->starts_at->format('D j M, g:i A') . ' · RM ' . number_format($booking->total_cents / 100, 2))
@section('intro', 'A player just booked through your booking page.')
@section('button', 'View bookings')
@section('url', route('bookings.index'))
@section('footer', 'You get this because you manage a venue on SetelCourt.')
