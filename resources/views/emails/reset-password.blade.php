<!DOCTYPE html>
<html lang="lv">
<body style="margin:0;background:#f4f1f8;font-family:Arial,sans-serif;color:#30253b;">
  <table width="100%" style="padding:32px 12px;"><tr><td align="center">
    <table width="600" style="max-width:100%;background:#fff;border-radius:20px;overflow:hidden;">
      <tr><td style="padding:34px;background:#30213c;background-image:linear-gradient(135deg,#30213c,#6a4d83);text-align:center;color:#fff;font-size:20px;font-weight:bold;">Radu Burziņš</td></tr>
      <tr><td style="padding:38px 36px;">
        <p style="color:#765a8e;font-size:12px;font-weight:bold;text-transform:uppercase;">Paroles atjaunošana</p>
        <h1>Sveiki, {{ $userName }}!</h1>
        <p style="line-height:1.65;">Saņēmi šo ziņojumu, jo tika pieprasīta paroles maiņa. Nospied pogu, lai izveidotu jaunu paroli.</p>
        <p style="text-align:center;margin:28px 0;"><a href="{{ $resetUrl }}" style="display:inline-block;padding:15px 26px;border-radius:10px;background:#684b82;color:#fff;text-decoration:none;font-weight:bold;">Atjaunot paroli</a></p>
        <p style="font-size:13px;">Saite derīga {{ $expirationMinutes }} minūtes.</p>
        <p style="font-size:13px;word-break:break-all;"><a href="{{ $resetUrl }}" style="color:#684b82;">{{ $resetUrl }}</a></p>
      </td></tr>
    </table>
  </td></tr></table>
</body>
</html>
