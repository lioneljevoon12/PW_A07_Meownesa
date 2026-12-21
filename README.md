# MeowNesa

Sistem informasi manajemen adopsi kucing untuk Jaga Satwa UNESA. Aplikasi ini dibuat untuk UAS mata kuliah Pemrograman Web. Pengunjung bisa melihat katalog kucing dan mengajukan adopsi tanpa akun, sedangkan admin mengelola data kucing, pakan, kesehatan, sampai serah terima adopsi.

## Teknologi yang dipakai
- PHP 8.2 dengan PDO
- Composer (autoload PSR-4 dan PHPMailer)
- MySQL/MariaDB
- jQuery 3.7 (Ajax)
- Bootstrap 5.3 dan Bootstrap Icons

## Cara menjalankan (XAMPP, Windows)
1. Nyalakan MySQL di XAMPP.
2. Jalankan `composer install`, lalu `copy .env.example .env`. Kalau kredensial database berbeda, ubah di file `.env`.
3. Pasang database beserta data contoh:
   ```powershell
   php bin/install.php --fresh
   ```
4. Jalankan server:
   ```powershell
   php -S localhost:8080 -t public public/index.php
   ```
5. Buka http://localhost:8080. Halaman login admin ada di `/login`.

Akun yang tersedia dari seed:
- `superadmin@unesa.ac.id`
- `admin@jagasatwa.unesa.ac.id`

Password keduanya diambil dari `SEED_PASSWORD` di `.env` (default: `admin123`).

Kalau mau di-deploy ke hosting PHP biasa, arahkan document root ke folder `public/`. Alternatif lain: isi `public/` diupload ke `htdocs`, sedangkan `app/`, `config/`, dan `database/` ditaruh di luar web root.

## Ekspor database untuk pengumpulan
1. Jalankan `php bin/install.php --fresh` supaya datanya bersih dari sisa percobaan.
2. Buka phpMyAdmin, pilih database `meownesa_uas`, masuk ke tab Ekspor, pilih metode Kustom, centang `DROP TABLE` dan `CREATE DATABASE`, format SQL.
3. Simpan hasilnya sebagai `meownesa_uas.sql` di folder `database/`.