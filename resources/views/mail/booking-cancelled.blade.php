<p>Hi {{ $booking->customer_name }},</p>
<p>Your booking for <strong>{{ $booking->court->name }}</strong> on {{ $booking->starts_at->format('l, j F Y, g:i A') }} has been cancelled by the venue. Please contact them if this is unexpected.</p>
