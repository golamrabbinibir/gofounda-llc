<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light only">
<title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#fbf7f4;-webkit-text-size-adjust:100%;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $heading }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbf7f4;">
<tr><td align="center" style="padding:28px 14px 40px;">
  <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;">

    <!-- top row: logo + label -->
    <tr><td style="padding:0 6px 22px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
        <td align="left" style="vertical-align:middle;">
          @if($d['logo_url'])<span style="display:inline-block;background:{{ $d['header_from'] }};background-image:linear-gradient(120deg,{{ $d['header_from'] }},{{ $d['header_to'] }});border-radius:14px;padding:11px 18px;"><img src="{{ $d['logo_url'] }}" alt="{{ $d['brand_name'] }}" height="30" style="height:30px;width:auto;border:0;display:block;"></span>@else<span style="font-size:24px;font-weight:800;color:{{ $d['header_to'] }};">{{ $d['brand_name'] }}</span>@endif
        </td>
        <td align="right" style="vertical-align:middle;font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#8a817b;">{{ $tag }}</td>
      </tr></table>
    </td></tr>

    <!-- card -->
    <tr><td style="background:#ffffff;border:1px solid #efe4dc;border-radius:20px;overflow:hidden;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr><td style="height:5px;font-size:0;line-height:0;background:{{ $d['button_color'] }};background-image:linear-gradient(90deg,{{ $d['button_color'] }},{{ $d['header_to'] }} 55%,{{ $d['header_from'] }});">&nbsp;</td></tr>
        <tr><td style="padding:34px 38px 8px;">
          <span style="display:inline-block;padding:7px 14px;border-radius:999px;background:#fde4e8;color:{{ $d['header_to'] }};font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;">{{ $tag }}</span>
          <h1 style="margin:20px 0 18px;font-size:26px;line-height:1.3;font-weight:800;color:#1b1613;">{{ $heading }}</h1>
          {!! $bodyHtml !!}
          @if($button && $buttonUrl)
          <table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 14px;"><tr><td style="border-radius:12px;background:{{ $d['button_color'] }};">
            <a href="{{ $buttonUrl }}" style="display:inline-block;padding:14px 30px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:12px;">{{ $button }}</a>
          </td></tr></table>
          <p style="margin:0 0 22px;font-size:12px;line-height:1.6;color:#9a918a;">Button not working? Copy this link into your browser:<br><a href="{{ $buttonUrl }}" style="color:#7a716a;word-break:break-all;">{{ $buttonUrl }}</a></p>
          @endif
        </td></tr>
        <tr><td style="padding:0 38px 34px;">
          <p style="margin:0;font-size:14px;line-height:1.6;color:#7a716a;">Best regards,<br><strong style="color:#1b1613;">{{ $signature }}</strong></p>
        </td></tr>
      </table>
    </td></tr>

    <!-- footer -->
    <tr><td style="padding:24px 20px 0;text-align:center;">
      <p style="margin:0 0 8px;font-size:12px;line-height:1.7;color:#9a918a;">{{ $footer }}</p>
      @if($d['support_email'])<p style="margin:0 0 8px;font-size:12px;color:#9a918a;">Need help? <a href="mailto:{{ $d['support_email'] }}" style="color:{{ $d['header_to'] }};text-decoration:none;font-weight:600;">{{ $d['support_email'] }}</a></p>@endif
      <p style="margin:0;font-size:11px;color:#b5aca5;">&copy; {{ date('Y') }} {{ $d['brand_name'] }}. All rights reserved.</p>
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
