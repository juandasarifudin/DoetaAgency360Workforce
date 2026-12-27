<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>ID Login &amp; Password Sementara - Doeta 360 Workforce</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 24px;">
    <p style="font-size: 12px; font-weight: bold; color: #d97706; letter-spacing: 0.05em; margin: 0;">JUANDA DOETA AGENCY</p>
    <h1 style="font-size: 20px; margin: 8px 0 16px;">ID Login &amp; Password Sementara Doeta 360 Workforce</h1>

    <p>Halo <strong>{{ $user->name }}</strong>,</p>
    <p>Akun Anda dengan peran <strong>{{ $user->role?->label() ?? $user->role }}</strong> telah dibuat/diperbarui passwordnya oleh Super Admin.</p>

    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px; margin: 20px 0;">
        <p style="margin: 0 0 6px; font-size: 13px; color: #475569;">ID Login (gunakan untuk masuk, bukan email):</p>
        <p style="margin: 0; font-family: monospace; font-size: 24px; font-weight: bold; letter-spacing: 0.1em; color: #0f172a;">{{ $user->login_id }}</p>
    </div>

    <div style="background: #fffbeb; border: 1px solid #fcd34d; border-radius: 8px; padding: 16px; margin: 20px 0;">
        <p style="margin: 0 0 6px; font-size: 13px; color: #92400e;">Password Sementara:</p>
        <p style="margin: 0; font-family: monospace; font-size: 22px; font-weight: bold; letter-spacing: 0.1em; color: #0f172a;">{{ $plainPassword }}</p>
    </div>

    <p>Silakan login di <a href="{{ route('login') }}">{{ route('login') }}</a> menggunakan <strong>ID Login {{ $user->login_id }}</strong> dan password sementara di atas.</p>
    <p><strong>Demi keamanan, Anda wajib mengganti password sementara ini pada login pertama.</strong> Password ini hanya dikirim sekali dan tidak disimpan dalam bentuk teks biasa di sistem.</p>

    @if ($user->picDivision)
        <p>Divisi PIC Anda: <strong>{{ $user->picDivision->name }}</strong></p>
    @endif

    <p style="font-size: 12px; color: #64748b; margin-top: 24px;">Jika Anda tidak meminta akun ini, hubungi Super Admin.</p>
</body>
</html>
