# Sistem Informasi Pengarsipan Surat (Web, PHP + MySQL)

Aplikasi **pengarsipan surat masuk & keluar** berbasis web, sesuai kebutuhan di laporan Anda—aktor **Admin (Sub Bagian Umum)** dan **Camat**, dengan fitur: pencatatan surat masuk/keluar, penomoran otomatis, unggah lampiran, disposisi, pencarian & filter, serta laporan + ekspor CSV.

## Teknologi
- PHP 8+, MySQL/MariaDB, Apache (XAMPP oke)
- CSS modern (tanpa framework), responsif
- Prepared statements (mysqli), CSRF protection, Role-based access

## Struktur Folder
```
sisfosurat/
  assets/
    styles.css
  includes/
    config.php           <- set kredensial DB di sini
    db.php
    csrf.php
    auth.php
    helpers.php
  public/
    index.php
    login.php
    logout.php
    surat/
      index.php
      create.php
      edit.php
      show.php
    disposisi/
      create.php
    laporan/
      index.php
      export_csv.php
  sql/
    schema.sql
    seed.sql
  README.md
```

## Instalasi
1. Buat database: `sisfosurat` (atau nama lain).
2. Import `sql/schema.sql`, lalu `sql/seed.sql`.
3. Salin folder `sisfosurat` ke `htdocs` (XAMPP).
4. Edit `includes/config.php`:
   ```php
   define('DB_HOST','localhost');
   define('DB_NAME','sisfosurat');
   define('DB_USER','root');
   define('DB_PASS','');
   define('BASE_URL','http://localhost/sisfosurat/public');
   ```
5. Buka `http://localhost/sisfosurat/public/login.php`

## Akun Default
- **admin** / `admin123` (role: admin)
- **camat** / `camat123` (role: camat)

## Catatan
- Penomoran otomatis: `NNN/SM/TM/YYYY` (surat masuk) dan `NNN/SK/TM/YYYY` (surat keluar).
- Ukuran lampiran maksimum 5MB; ekstensi diizinkan: pdf, doc, docx, jpg, jpeg, png.
- CSRF single-use token per form.
- Anda bisa menyesuaikan format penomoran pada fungsi `generate_nomor_surat()`.