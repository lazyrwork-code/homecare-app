<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Admin Homecare – Backend

Proyek ini adalah backend untuk aplikasi **Admin Homecare**, dibangun menggunakan **Laravel 8**.  
Fungsinya sebagai layanan API dan backend administration untuk mengelola:

- Autentikasi dan sesi pasien
- Verifikasi email pasien
- Data akun pengguna/admin

Struktur project mengikuti standar Laravel, sehingga mudah dikembangkan dan diintegrasikan dengan layanan lain (misalnya mobile app atau frontend terpisah).

## Teknologi Utama

- PHP ^7.3 atau ^8.0
- Laravel ^8.x
- Database: SQLite (default) atau database lain (MySQL/PostgreSQL) sesuai konfigurasi
- Vite + Tailwind CSS untuk asset frontend

## Persyaratan

- PHP 7.3+ (disarankan 8.x)
- Composer
- Node.js + npm (opsional, hanya jika ingin menjalankan build/dev asset)
- Ekstensi PHP umum aktif (mbstring, openssl, pdo, dll.)

## Instalasi

1. Clone repository

   ```bash
   git clone https://github.com/IT-SOMA-Team/homecare-go-admin.git
   cd homecare-go-admin
   ```

2. Install dependency PHP

   ```bash
   composer install
   ```

3. Salin file environment dan generate APP_KEY

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Konfigurasi database

   Secara default `.env.example` menggunakan `DB_CONNECTION=sqlite`.

   - Jika ingin tetap memakai **SQLite**:
     - Buat file database:

       ```bash
       touch database/database.sqlite
       ```

     - Pastikan di `.env`:

       ```env
       DB_CONNECTION=sqlite
       ```

   - Jika ingin memakai **MySQL/PostgreSQL**, ubah di `.env`:

     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=homecare_admin
     DB_USERNAME=root
     DB_PASSWORD=
     ```

     Sesuaikan dengan konfigurasi database lokal kamu.

5. Jalankan migrasi database

   ```bash
   php artisan migrate
   ```

## Menjalankan Aplikasi

Jalankan server pengembang Laravel:

```bash
php artisan serve
```

Secara default aplikasi dapat diakses di `http://localhost:8000`.

## Asset Frontend (Opsional)

Jika kamu ingin mengubah tampilan atau asset frontend:

1. Install dependency Node

   ```bash
   npm install
   ```

2. Jalankan Vite dev server

   ```bash
   npm run dev
   ```

3. Untuk build production:

   ```bash
   npm run build
   ```

## Testing

Jalankan test bawaan Laravel:

```bash
php artisan test
```

Atau:

```bash
./vendor/bin/phpunit
```

Pastikan semua test lulus sebelum melakukan deployment.

---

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

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
