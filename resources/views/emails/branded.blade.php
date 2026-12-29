<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body style="margin:0;padding:0;background-color:#F8F3EA;font-family:'Segoe UI',Arial,sans-serif;color:#382719;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F8F3EA;padding:28px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#FFFDF9;border:1px solid #E8D8C3;border-radius:16px;overflow:hidden;box-shadow:0 6px 20px rgba(56,39,25,0.08);">
          <tr>
            <td style="background:linear-gradient(135deg,#737744 0%,#5A5E34 100%);padding:24px 28px;text-align:center;">
              <div style="font-family:Georgia,serif;font-size:22px;font-weight:700;color:#FFFDF9;letter-spacing:0.3px;">
                {{ $brand->business_name }}
              </div>
              <div style="font-size:12px;color:#EFE7DA;margin-top:4px;">
                {{ $brand->tagline }}
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <h1 style="margin:0 0 12px;font-family:Georgia,serif;font-size:22px;color:#382719;">{{ $headline }}</h1>
              <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#4B3829;">Hi {{ $greetingName }},</p>
              <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#4B3829;">{{ $introText }}</p>

              @if(count($summaryRows) > 0)
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#FAF5ED;border:1px solid #E8D8C3;border-radius:12px;padding:6px 16px;margin-bottom:24px;">
                @foreach($summaryRows as $row)
                <tr>
                  <td style="padding:10px 0;border-bottom:1px solid #EFE7DA;color:#6E5A49;font-size:14px;">{{ $row['label'] }}</td>
                  <td style="padding:10px 0;border-bottom:1px solid #EFE7DA;color:#382719;font-size:14px;font-weight:600;text-align:right;">{{ $row['value'] }}</td>
                </tr>
                @endforeach
              </table>
              @endif

              <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                  <td align="center" style="padding:4px 0 8px;">
                    <a href="{{ $ctaUrl }}" target="_blank" style="display:inline-block;background-color:#70401F;color:#FFFFFF;text-decoration:none;font-size:15px;font-weight:600;padding:13px 28px;border-radius:999px;">
                      {{ $ctaLabel }}
                    </a>
                  </td>
                </tr>
              </table>

              <p style="margin:20px 0 0;font-size:13px;line-height:1.5;color:#6E5A49;text-align:center;">{{ $footerNote }}</p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#FAF5ED;border-top:1px solid #E8D8C3;padding:14px 28px;text-align:center;font-size:12px;color:#7D6A5B;">
              {{ implode(' · ', array_filter([$brand->business_name, $brand->contact_mobile, $brand->contact_email])) }}
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
