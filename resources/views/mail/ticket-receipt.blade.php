<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('We received your request') }}</title>
</head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">
        <p style="margin:0 0 4px;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#6366f1;font-weight:600;">
            {{ config('app.name') }}
        </p>

        <h1 style="margin:0 0 16px;font-size:20px;line-height:1.3;">
            {{ __('We received your request :ref', ['ref' => $reference]) }}
        </h1>

        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;">
            {{ __('Hi :name,', ['name' => $requesterName]) }}
        </p>

        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;">
            {{ __('Thanks for contacting support. Your request has been logged and an agent will pick it up shortly.') }}
        </p>

        <table role="presentation" style="width:100%;margin:0 0 20px;border-collapse:collapse;font-size:13px;">
            <tr>
                <td style="padding:6px 0;color:#64748b;width:120px;">{{ __('Reference') }}</td>
                <td style="padding:6px 0;font-weight:600;">{{ $reference }}</td>
            </tr>
            <tr>
                <td style="padding:6px 0;color:#64748b;">{{ __('Subject') }}</td>
                <td style="padding:6px 0;">{{ $ticketSubject }}</td>
            </tr>
        </table>

        <a href="{{ $ticketUrl }}" style="display:inline-block;padding:10px 18px;border-radius:8px;background:#4f46e5;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;">
            {{ __('View your ticket') }}
        </a>

        <p style="margin:24px 0 0;font-size:12px;line-height:1.6;color:#64748b;">
            {{ __('You can reply to this request from your ticket page. Please keep the reference handy.') }}
        </p>
    </div>
</body>
</html>
