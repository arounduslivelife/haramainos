# Panduan Instalasi HaramainOS di VPS aaPanel (Apache + Domain + SSL)

Dokumen ini menjelaskan langkah instalasi **HaramainOS** pada VPS baru yang menggunakan **aaPanel + Apache + Domain + SSL + Database MariaDB/MySQL**.

---

## Tahap 1 — Konfigurasi di aaPanel

1. **Periksa PHP Disabled Functions:**
   - Masuk ke **App Store → PHP 8.2 / 8.3 → Setting → Disabled functions**.
   - Hapus `proc_open`, `putenv`, dan `symlink` jika masih ada di daftar blokir (dibutuhkan untuk Composer, `storage:link`, dan fitur **Pembaruan Sistem HaramainOS**).
2. **Tambahkan Website (`Website → Add Site`):**
   - Masukkan domain Anda (misal `app.travelanda.com`).
   - Pilih **PHP 8.2 / 8.3**.
   - Catat kredensial database yang sudah Anda siapkan (**Nama DB, Username, Password**).
3. **Atur Site Directory (Klik Domain → `Site Directory`):**
   - **Anti-XSS attack (`open_basedir`):** **Hilangkan centang (Uncheck)** agar `/public/index.php` diizinkan mengakses `../vendor` dan `../storage`.
   - **Running Directory:** ubah ke **`/public`** → klik **Save**.
   - *(Catatan: tidak perlu mengatur URL Rewrite manual di Apache karena `public/.htaccess` sudah menangani routing Laravel & header `Authorization: Bearer` untuk API Flutter.)*
4. **Aktifkan SSL (`SSL → Let's Encrypt`):**
   - Centang domain → klik **Apply**, lalu aktifkan toggle **Force HTTPS**.

---

## Tahap 2 — Clone & Jalankan Script Persiapan di Terminal aaPanel

1. Buka **Files** → masuk ke folder website (misal `/www/wwwroot/app.travelanda.com`).
2. Hapus file bawaan aaPanel (`index.html`, `404.html`, `.htaccess` di root jika ada).
3. Klik **Terminal** di pojok atas folder tersebut, lalu jalankan:

```bash
git clone https://github.com/arounduslivelife/haramainos.git .
bash setup-aapanel.sh
```

> **Catatan:** VPS tidak perlu menginstall Node.js/npm karena aset frontend hasil build (`public/build/`) sudah disertakan di dalam repository.

---

## Tahap 3 — Jalankan Web Installer di Browser

1. Buka **`https://domainanda.com`** di browser → otomatis diarahkan ke **`https://domainanda.com/install`**.
2. **Langkah 1 (Cek Server):** pastikan seluruh indikator PHP, ekstensi, dan izin folder berstatus **`✓`**.
3. **Langkah 2 (Database):** masukkan Host (`127.0.0.1`), Port (`3306`), Nama Database, Username, & Password → klik **Tes Koneksi Database**.
4. **Langkah 3 (Identitas Travel & Admin):** isi Nama Travel, pastikan URL Aplikasi sudah `https://domainanda.com`, buat akun Admin → klik **Install Sekarang**.

---

## Tahap 4 — Hasil Instalasi & Update ke Depan

- Sistem otomatis mengatur `.env` ke mode produksi (`APP_ENV=production`, `APP_DEBUG=false`), membuat symlink `public/storage`, menjalankan migrasi seluruh tabel, mengisi **hanya data default** (COA, Kas/Bank, Jenis Biaya, 18 Item Perlengkapan Default, 7 Dokumen, 3 Kantor Imigrasi Default, & Akun Admin), serta membuat kunci `storage/installed` sehingga `/install` terkunci permanen.
- Untuk pembaruan di masa depan, cukup buka **Pengaturan & User → Pembaruan Sistem HaramainOS** → klik **Periksa Pembaruan** → **Perbarui Aplikasi & Database**.
