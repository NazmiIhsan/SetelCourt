@php
    $paid = $booking->payment_status === 'paid';
    $cancelled = $booking->status === 'cancelled' || ($isCancellation ?? false);
    $payment = match (true) {
        $booking->payment_status === 'refunded' => 'Refunded',
        $cancelled && $paid => 'Paid, contact the venue',
        $cancelled => 'Nothing to pay',
        $paid => 'Paid online',
        default => 'Pay at the venue',
    };
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:22px; background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:10px;">
    <tr>
        <td colspan="2" style="padding:18px 18px 14px; border-bottom:1px dashed #cbd5e1;">
            <div style="font-size:13px; color:#64748b;">{{ $booking->starts_at->format('l, j F Y') }}</div>
            <div style="margin-top:2px; font-size:24px; font-weight:800; color:#0b1f3a; @if ($cancelled) text-decoration:line-through; @endif">
                {{ $booking->starts_at->format('g:i A') }} – {{ $booking->ends_at->format('g:i A') }}
            </div>
        </td>
    </tr>
    @foreach (array_filter([
        'Court' => $booking->court->name,
        'Venue' => $booking->tenant->name,
        'Name' => ($showCustomer ?? false) ? $booking->customer_name : null,
        'Phone' => ($showCustomer ?? false) ? $booking->customer_phone : null,
        'Email' => ($showCustomer ?? false) ? $booking->customer_email : null,
        'Booking no.' => '#' . $booking->id,
        'Total' => 'RM ' . number_format($booking->total_cents / 100, 2),
        'Payment' => $payment,
    ]) as $label => $value)
        <tr>
            <td style="padding:{{ $loop->first ? '12px' : '5px' }} 8px {{ $loop->last ? '14px' : '5px' }} 18px; font-size:13px; color:#64748b; white-space:nowrap; vertical-align:top;">{{ $label }}</td>
            <td align="right" style="padding:{{ $loop->first ? '12px' : '5px' }} 18px {{ $loop->last ? '14px' : '5px' }} 8px; font-size:14px; font-weight:600; color:#0b1f3a; word-break:break-word;">{{ $value }}</td>
        </tr>
    @endforeach
</table>
