<p>Hi {{ $booking->customer_name }},</p>
<p>Your booking is confirmed:</p>
<p><strong>{{ $booking->court->name }}</strong><br>
{{ $booking->starts_at->format('l, j F Y') }}, {{ $booking->starts_at->format('g:i A') }} – {{ $booking->ends_at->format('g:i A') }}<br>
@if ($booking->payment_status === 'paid')Paid: RM {{ number_format($booking->total_cents / 100, 2) }}@else Total: RM {{ number_format($booking->total_cents / 100, 2) }} (pay at the venue)@endif</p>
<p>See you on court!</p>
