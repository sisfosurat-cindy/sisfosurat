# SISFOSURAT
## Sistem Informasi Pengarsipan Surat Kecamatan Tuah Madani

SISFOSURAT merupakan aplikasi berbasis web yang digunakan untuk mengelola administrasi dan pengarsipan surat masuk, surat keluar, serta disposisi surat pada Kecamatan Tuah Madani.

Aplikasi ini dirancang untuk membantu proses pencatatan, penyimpanan, pencarian, dan pelaporan surat agar lebih terstruktur dan efisien.

## Fitur Sistem

- Login dan autentikasi pengguna.
- Pengelolaan surat masuk.
- Pengelolaan surat keluar.
- Penomoran surat.
- Pengelolaan disposisi surat.
- Unggah dan penyimpanan lampiran surat.
- Pencarian dan filter data surat.
- Pengelolaan laporan surat.
- Ekspor laporan ke format CSV.
- Pengelolaan profil pengguna.
- Hak akses berdasarkan peran Admin dan Camat.

## Teknologi yang Digunakan

- PHP 8+
- MySQL / MariaDB
- HTML
- CSS
- JavaScript
- Apache Web Server
- XAMPP
- Chart.js
- mPDF

## Struktur Folder

```text
sisfosurat/
├── assets/
├── includes/
├── public/
│   ├── disposisi/
│   ├── file/
│   ├── laporan/
│   ├── partials/
│   ├── surat/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── profile.php
│   └── reset_password.php
├── README.md
└── surat.sql
```

## Instalasi Lokal

1. Install XAMPP pada komputer.
2. Salin folder SisfoSurat ke direktori `htdocs`.
3. Jalankan Apache dan MySQL.
4. Buat database melalui phpMyAdmin.
5. Import database dari file `surat.sql`.
6. Sesuaikan konfigurasi database pada `includes/config.php` berdasarkan konfigurasi lokal.
7. Buka aplikasi melalui browser menggunakan alamat lokal.

## Keamanan

- Menggunakan autentikasi pengguna.
- Menerapkan pembatasan hak akses berdasarkan peran.
- Menggunakan prepared statements untuk query database.
- Menggunakan perlindungan CSRF.
- Menyimpan konfigurasi lokal di luar repository publik.

## Pengembang

SISFOSURAT merupakan proyek pengembangan Sistem Informasi untuk pengelolaan administrasi surat pada Kecamatan Tuah Madani.

