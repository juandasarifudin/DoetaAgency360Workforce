# DoetaAgency360Workforce

Internal Laravel 13 workforce application (single agency) — manpower request, booking, roster, PIC QR/GPS attendance, HRD review & Submit to Payroll, Finance batch & Excel export.

## Setup di Server (MySQL/MariaDB)

1. Buat database kosong, misal `workforce360`, lalu atur `.env`:

```env
APP_NAME=DoetaAgency360Workforce
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...   # jalankan: php artisan key:generate
APP_URL=https://domain-anda

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=workforce360
DB_USERNAME=root
DB_PASSWORD=...
```

2. Import 2 file SQL yang sudah disediakan (urutan penting):

```sh
mysql -u root -p workforce360 < database/sql/01_schema.sql
mysql -u root -p workforce360 < database/sql/02_data.sql
```

- `01_schema.sql` = struktur tabel + index + FK (tanpa data).
- `02_data.sql` = data master, akun user, tabel `migrations`, dan data dummy attendance/payroll (10–21 Des 2026).
- Setelah import, `php artisan migrate` akan melaporkan `Nothing to migrate`.

3. Jalankan aplikasi:

```sh
composer install --no-dev --optimize-autoloader
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

### Akun Demo

| Role | Email | Password |
|---|---|---|
| Super Admin / Admin | `admin@workforce360.test` | `password` |
| HRD / PIC | `pic@workforce360.test` | `password` |
| Finance | `finance@workforce360.test` | `password` |

Alur resmi: **HRD → Review Absensi → Submit to Payroll** → **Finance → Batch Payroll → Download Excel / Reject / Tandai Paid**.
Menu HRD default menampilkan tanggal hari ini; untuk dummy 10–20 Des 2026 atur filter tanggal manual.

### Registrasi Pekerja & Biaya Transfer
- **Path A (Self-Registration):** `/register` — wajib token akses 6 digit harian (rotasi otomatis 00:00 WIB, 1 baris aktif tanpa riwayat, throttle + maksimal 5 gagal → block 15 menit). Status mulai `Pending` sampai diverifikasi Admin.
- **Path B (Admin):** menu **Verifikasi Registrasi → Tambah Pekerja Manual** — status langsung `Approved`.
- **KTP:** disimpan privat di `storage/app/private/ktp` (disk `ktp_private`, tanpa URL publik), hanya bisa dilihat Admin yang berwenang, dan **dihapus permanen** setelah `Approve` atau `Reject` final. DB hanya menyimpan fakta verifikasi, Admin, dan waktu. Opsional: `php artisan registration:cleanup-ktp`.
- **Token:** dapat dilihat/dirotasi hanya oleh Super Admin atau Admin dengan izin `can_manage_registration_token` (diatur di menu **Pengaturan**).
- **Biaya Administrasi Transfer:** default BCA Rp0, non-BCA Rp2.500 per transaksi gajian (dipotong sekali dari THP per batch, bukan per hari kerja). Dapat diubah Super Admin di menu **Pengaturan**; rincian THP Bruto / Biaya / THP Bersih tampil di **Pendapatan Saya** dan detail **Batch Payroll (Finance)**.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
