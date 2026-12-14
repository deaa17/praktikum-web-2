# Aplikasi Katalog Buku Praktikum Pemrograman Web

Aplikasi Laravel untuk pengelolaan dan pencarian katalog buku dengan autentikasi sesi, otorisasi multi-peran (`admin` dan `pembaca`), validasi masukan, perlindungan CSRF, dan Blade escaping.

## Status Lingkungan & Deployment

- **Status saat ini:** **Belum dideploy** ke server staging/hosting publik.
- **Lingkungan aktif:** Berjalan dan diuji secara lokal melalui `php artisan serve` pada `http://127.0.0.1:8000` dengan PHP `8.4.x`, Laravel `13.x`, dan MySQL `8.4`.

## Cara Menjalankan di Lingkungan Lokal

1. Pastikan PHP (`^8.3`), Composer, dan layanan MySQL aktif.
2. Instal dependensi PHP:
   ```bash
   composer install
   ```
3. Salin `.env.example` menjadi `.env`, sesuaikan koneksi MySQL lokal (`DB_DATABASE=praktikum_web`), lalu generate application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Jalankan migrasi dan seeder data awal (`Pemrograman`, `Basis Data`, `BK001`, `BK002`):
   ```bash
   php artisan migrate --seed
   ```
5. Siapkan akun uji lokal (`admin` dan `pembaca`) melalui `php artisan tinker` tanpa menyimpan kata sandi di dalam repositori. Kredensial akun uji disampaikan secara terpisah dan aman kepada dosen pengampu saat demonstrasi.
6. Jalankan server pengembangan lokal dan buka `http://127.0.0.1:8000`:
   ```bash
   php artisan serve
   ```

## Pengujian

- Jalankan seluruh suite pengujian otomatis (menggunakan konfigurasi `phpunit.xml` dengan SQLite in-memory):
  ```bash
  php artisan test --filter=AksesBukuTest
  php artisan test
  ```
- Pengujian token CSRF dilakukan secara manual terhadap server aktif (`http://127.0.0.1:8000`) karena middleware CSRF dinonaktifkan dalam HTTP test Laravel.

## Checklist Kesiapan Deployment Aman (Staging / Produksi)

Sebelum aplikasi diunggah ke staging/produksi yang diizinkan:
1. **Sebelum unggah:** Pastikan perubahan sudah di-commit, buat backup basis data, dan catat versi PHP/Composer serta dependensi.
2. **Konfigurasi `.env`:** Atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain/URL tujuan, dan simpan `.env` secara privat (jangan pernah di-commit). Jangan membuat ulang `APP_KEY` pada aplikasi produksi yang sudah berjalan.
3. **Server:** Arahkan *document root* web server ke direktori `public/`, dan pastikan `storage/` serta `bootstrap/cache/` dapat ditulis oleh proses web server.
4. **Rilis:** Jalankan perintah berikut hanya pada server staging/produksi yang sudah memiliki izin & backup DB:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan optimize
   ```
5. **Verifikasi:** Uji akses `/login`, `/buku`, filter katalog, hak akses `admin` dan `pembaca`, serta logout.
