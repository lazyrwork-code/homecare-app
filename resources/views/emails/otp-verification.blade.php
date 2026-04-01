<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Kode OTP Verifikasi</title>
  <style>
    body { margin:0; padding:0; background:#f4f6f8; font-family:'Segoe UI',Arial,sans-serif; color:#333; }
    .wrapper { width:100%; padding:40px 0; background:#f4f6f8; }
    .container { max-width:480px; margin:0 auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,0.08); }
    .header { background:#0042AB; padding:36px 32px; text-align:center; }
    .header-brand { color:#fff; font-size:22px; font-weight:700; margin:0 0 6px; }
    .header-brand span { color:#5dcaa5; }
    .header-tagline { color:#9fe1cb; font-size:12px; line-height:1.6; margin:0 0 18px; }
    .header-badge { display:inline-block; background:rgba(255,255,255,0.12); border-radius:20px; padding:5px 14px; font-size:12px; color:#e1f5ee; }
    .body { padding:36px 32px; }
    .body p { font-size:15px; line-height:1.6; margin:0 0 16px; color:#555; }
    .otp-box { margin:28px 0; text-align:center; }
    .otp-code { display:inline-block; background:#e1f5ee; border:2px dashed #0042AB; border-radius:10px; padding:16px 40px; font-size:36px; font-weight:800; letter-spacing:10px; color:#085041; }
    .otp-note { font-size:13px; color:#999; margin-top:10px; margin-bottom:16px; }
    .copy-btn { display:inline-block; background:#0042AB; color:#fff; border-radius:8px; padding:10px 24px; font-size:14px; font-weight:600; text-decoration:none; }
    .warning { background:#fff7ed; border-left:4px solid #f97316; border-radius:0 6px 6px 0; padding:12px 16px; font-size:13px; color:#92400e; margin-top:24px; }
    .footer { background:#f9fafb; padding:20px 32px; text-align:center; border-top:1px solid #eee; }
    .footer-brand { font-size:13px; font-weight:700; color:#0042AB; margin-bottom:6px; }
    .footer p { font-size:12px; color:#aaa; margin:4px 0; }
  </style>
</head>
<body>
<div class="wrapper">
  <div class="container">
    <div class="header">
      <div class="header-brand">Homecare-go <span>SOMA</span></div>
      <div class="header-tagline">
        Platform manajemen homecare terintegrasi untuk memudahkan<br>
        pengelolaan caregiver, pasien, dan layanan kesehatan di rumah.
      </div>
      <span class="header-badge">🔐 Verifikasi Akun</span>
    </div>

    <div class="body">
      <p>Halo, <strong>{{ $userName }}</strong>!</p>
      <p>Gunakan kode OTP berikut untuk menyelesaikan proses verifikasi akun Anda:</p>

      <div class="otp-box">
        <div class="otp-code">{{ $otpCode }}</div>
        <div class="otp-note">⏰ Berlaku selama <strong>10 menit</strong></div>
        {{-- Tombol copy — hanya berfungsi di email client yang support HTML --}}
      </div>

      <p>Masukkan kode ini pada halaman verifikasi. Jangan berikan kode ini kepada siapapun.</p>

      <div class="warning">
        ⚠️ Jika Anda tidak merasa mendaftar, abaikan email ini. Akun tidak akan aktif tanpa verifikasi.
      </div>
    </div>

    <div class="footer">
      <div class="footer-brand">Homecare-go SOMA</div>
      <p>Email ini dikirim otomatis, harap tidak membalas.</p>
      <p>&copy; {{ date('Y') }} Homecare-go SOMA. All rights reserved.</p>
    </div>
  </div>
</div>
</body>
</html>