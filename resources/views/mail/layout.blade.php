{{-- Shared email design. Tables and inline styles on purpose: Gmail and Outlook ignore most CSS. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title')</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; color:#0b1f3a;">
    {{-- Preview line shown next to the subject in the inbox --}}
    <div style="display:none; max-height:0; overflow:hidden;">@yield('preview')</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
                    <tr>
                        <td style="padding:0 4px 14px; font-size:20px; font-weight:800; letter-spacing:-0.3px;">
                            <span style="color:#0b1f3a;">Setel</span><span style="color:#1f9d57;">Court</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#ffffff; border:1px solid #e2e8f0; border-top:4px solid @yield('accent', '#1f9d57'); border-radius:12px; padding:28px 24px;">
                            <div style="font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:@yield('accent', '#1f9d57');">@yield('label')</div>
                            <h1 style="margin:6px 0 10px; font-size:22px; line-height:1.3; color:#0b1f3a;">@yield('title')</h1>
                            <p style="margin:0; font-size:15px; line-height:1.6; color:#475569;">@yield('intro')</p>

                            @isset($booking)
                                @include('mail.partials.booking-details')
                            @endisset

                            @if (isset($booking) && ($showQr ?? false))
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;">
                                    <tr>
                                        <td align="center">
                                            <img src="{{ $message->embedData(\App\Support\QrCode::png($booking->checkinUrl()), 'check-in-qr.png', 'image/png') }}" width="190" height="190" alt="Check-in code {{ $booking->checkin_code }}" style="display:block;">
                                            <div style="font-family:Menlo, Consolas, monospace; font-size:18px; letter-spacing:3px; color:#0b1f3a;">{{ $booking->checkin_code }}</div>
                                            <div style="margin-top:4px; font-size:13px; color:#64748b;">Show this at the counter when you arrive.</div>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @hasSection('button')
                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:22px;">
                                    <tr>
                                        <td style="background-color:#0b1f3a; border-radius:8px;">
                                            <a href="@yield('url')" style="display:inline-block; padding:12px 22px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none;">@yield('button')</a>
                                        </td>
                                    </tr>
                                </table>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:16px 8px 0; font-size:12px; line-height:1.6; color:#94a3b8;">
                            @yield('footer', isset($booking) ? 'Sent by SetelCourt for ' . $booking->tenant->name . '.' : 'Sent by SetelCourt.')
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
