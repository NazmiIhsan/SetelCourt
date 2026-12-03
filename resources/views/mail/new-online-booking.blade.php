<p>New online booking:</p>
<p><strong>{{ $booking->court->name }}</strong><br>
{{ $booking->starts_at->format('l, j F Y') }}, {{ $booking->starts_at->format('g:i A') }} – {{ $booking->ends_at->format('g:i A') }}<br>
{{ $booking->customer_name }} · {{ $booking->customer_phone }}@if ($booking->customer_email) · {{ $booking->customer_email }}@endif<br>
Total: RM {{ number_format($booking->total_cents / 100, 2) }} ({{ $booking->payment_status === 'paid' ? 'paid online' : 'pay at venue' }})</p>
