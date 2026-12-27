<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Akun Pekerja Disetujui - ID Login Anda - Doeta 360 Workforce</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 24px;">
    <p style="font-size: 12px; font-weight: bold; color: #d97706; letter-spacing: 0.05em; margin: 0;">JUANDA DOETA AGENCY</p>
    <h1 style="font-size: 20px; margin: 8px 0 16px;">Registrasi Pekerja Disetujui</h1>

    <p>Halo <strong>{{ $employee->full_name }}</strong>,</p>
    <p>Registrasi Anda telah <strong>disetujui oleh Admin</strong> dan akun Anda sudah aktif di Doeta 360 Workforce.</p>

    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px; margin: 20px 0;">
        <p style="margin: 0 0 6px; font-size: 13px; color: #475569;">ID Login / Kode Pekerja Anda:</p>
        <p style="margin: 0; font-family: monospace; font-size: 24px; font-weight: bold; letter-spacing: 0.1em; color: #0f172a;">{{ $employee->employee_code }}</p>
    </div>

    <p>Silakan login di <a href="{{ route('login') }}">{{ route('login') }}</a> dengan:</p>
    <ul>
        <li><strong>ID Login:</strong> {{ $employee->employee_code }}</li>
        <li><strong>Password:</strong> @if ($manual) password yang dibuatkan saat pendaftaran manual oleh Admin @else password yang Anda buat saat registrasi @endif</li>
    </ul>
    <p>Simpan ID Login ini baik-baik. Mulai sekarang <strong>login menggunakan ID Login, bukan email</strong>. Email tetap kami gunakan untuk pemberitahuan.</p>

    <p style="font-size: 12px; color: #64748b; margin-top: 24px;">Jika Anda tidak mengetahui password atau mengalami kendala, hubungi Admin Agency.</p>
</body>
</html>
