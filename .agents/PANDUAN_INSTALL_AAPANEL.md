# Panduan Teknis Instalasi & Troubleshooting HaramainOS (VPS aaPanel + Apache + SSL)

> **Target Pembaca:** Tim Teknis / Implementor Deployment HaramainOS untuk klien baru.  
> **Lingkungan Teruji:** Linux VPS + aaPanel + Apache + PHP 8.3 + MariaDB/MySQL + SSL Let's Encrypt.  
> **Prinsip Utama:** Instalasi bersih (**hanya data default**, 0 data dummy), tanpa perlu Node.js/npm di server (aset `public/build/` sudah siap pakai di repository).

---

## 0. Spesifikasi Minimum & Prasyarat VPS

| Komponen | Rekomendasi Minimum | Catatan |
|---|---|---|
| **OS** | Ubuntu 22.04 / 24.04, AlmaLinux / Rocky / CentOS 8+ | Dengan aaPanel aktif |
| **RAM + Swap** | RAM ≥ 1 GB + **Swap 2 GB (Wajib)** | Swap wajib aktif sebelum compile ekstensi PHP `fileinfo` |
| **Web Server** | Apache 2.4 (`mod_rewrite` aktif) | `public/.htaccess` otomatis menangani routing & API Bearer |
| **PHP** | PHP 8.2 / **8.3** | Ekstensi wajib: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `tokenizer`, `ctype`, `json`, `xml`, `zip`, `curl` |
| **Database** | MariaDB 10.6+ / MySQL 8.0+ | 1 database kosong + user & password per klien |
| **Composer** | **Versi ≥ 2.2** (terbaru) | Wajib untuk Laravel 12 |
| **Domain & SSL** | Domain mengarah ke IP VPS (A Record) + SSL Let's Encrypt | Wajib HTTPS untuk kamera OCR & keamanan API |

---

## Tahap 1 — Persiapan Server (RAM/Swap, PHP & Composer)

### 1.1 Pastikan Swap 2 GB Aktif (Wajib Sebelum Install Ekstensi PHP)
Jalankan di terminal SSH VPS:

```bash
free -h
```

Jika kolom **Swap** masih `0B` (atau `< 1G`), buat Swap 2 GB dulu (langsung aktif **tanpa restart VPS**):

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
free -h
```

> **Antisipasi Jika Gagal / VPS Sempat Hang Saat Install `fileinfo`:**  
> Proses compile `fileinfo` memakan ~1–1,5 GB RAM. Jika sebelumnya terlanjur gagal tanpa Swap dan aaPanel/web sempat berhenti, pulihkan **tanpa restart VPS**:
> ```bash
> sudo pkill -9 gcc cc1 make 2>/dev/null || true
> sudo sed -i '/fileinfo.so/d' /www/server/php/83/etc/php-cli.ini /www/server/php/83/etc/php.ini
> sudo bt restart
> sudo /etc/init.d/php-fpm-83 restart
> sudo /etc/init.d/httpd restart
> sudo /etc/init.d/mysqld status || sudo /etc/init.d/mysqld start
> ```
> *(Jika SSH juga macet total, lakukan Reboot 1× dari panel provider VPS, lalu buat Swap 2 GB terlebih dahulu sebelum mengulang.)*

### 1.2 Aktifkan Ekstensi PHP 8.3 & Hapus Blokir Fungsi
Di **aaPanel → App Store → PHP 8.3 → Setting**:
1. **Install extensions:** install **`fileinfo`** (tunggu sampai status *Installed* dan pastikan **Service** berstatus `On`).
2. **Disabled functions:** hapus **`proc_open`**, **`putenv`**, dan **`symlink`** jika masih ada di daftar blokir (dibutuhkan Composer, `storage:link`, dan fitur **Pembaruan Sistem HaramainOS**).
3. **Pastikan PHP CLI juga memuat `fileinfo`:**
   ```bash
   grep -q "fileinfo.so" /www/server/php/83/etc/php-cli.ini || echo "extension = fileinfo.so" | sudo tee -a /www/server/php/83/etc/php-cli.ini
   /www/server/php/83/bin/php -m | grep -i fileinfo
   ```
   > **Antisipasi:** Jika perintah terakhir tidak menampilkan `fileinfo`, berarti ekstensi belum terinstall sempurna di aaPanel (ulang langkah 1.2 poin 1 setelah memastikan Swap 2 GB aktif).

### 1.3 Pastikan Composer Versi ≥ 2.2
Cek versi Composer (`composer -V`). Jika masih versi `2.0.x` atau belum ada, perbarui:

```bash
sudo curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer
sudo ln -sf /usr/local/bin/composer /usr/bin/composer
composer -V
```

> **Antisipasi:** Jika muncul error `laravel/framework requires composer-runtime-api ^2.2 -> found 2.0.0`, artinya Composer belum ter-update — jalankan 2 baris update di atas.

---

## Tahap 2 — Buat Website, Database & SSL di aaPanel

Ganti `DOMAIN_KLIEN` pada semua perintah di bawah dengan domain asli klien (misal `app.travelklien.com`).

1. **Website → Add Site:**
   - **Domain:** isi `DOMAIN_KLIEN`.
   - **Database:** pilih MySQL/MariaDB (catat **Nama DB, Username, Password**) atau gunakan database kosong yang sudah disiapkan.
   - **PHP Version:** pilih **PHP-83**.
2. **Klik Domain → `Site Directory`:**
   - **Anti-XSS attack (`open_basedir`):** **Hilangkan centang (Uncheck)**.
   - **Running Directory:** ubah dari `/` menjadi **`/public`** → klik **Save**.
3. **Klik Domain → `SSL` → `Let's Encrypt`:**
   - Centang domain → klik **Apply**, lalu nyalakan toggle **Force HTTPS**.

> **Antisipasi Wajib (Cek Konfigurasi Apache Port 80 & 443):**  
> Terkadang aaPanel hanya mengubah `DocumentRoot` pada Port 80 sementara Port 443 masih mengarah ke folder root sehingga muncul `Not Found (Apache Server Port 443)`. Pastikan keduanya mengarah ke `/public` lewat terminal:
> ```bash
> DOMAIN="DOMAIN_KLIEN"
> sudo sed -Ei "s|/www/wwwroot/${DOMAIN}/?\"|/www/wwwroot/${DOMAIN}/public\"|g" /www/server/panel/vhost/apache/${DOMAIN}.conf
> sudo grep -nE "VirtualHost|DocumentRoot|Directory |AllowOverride" /www/server/panel/vhost/apache/${DOMAIN}.conf
> sudo /etc/init.d/httpd reload
> ```
> Pastikan output `grep` menampilkan `/www/wwwroot/DOMAIN_KLIEN/public` dan `AllowOverride All` pada **kedua** blok (`*:80` dan `*:443`).

---

## Tahap 3 — Clone Aplikasi & Jalankan Script Persiapan

Jalankan blok perintah berikut di terminal SSH (ganti `DOMAIN_KLIEN`):

```bash
DOMAIN="DOMAIN_KLIEN"
cd /www/wwwroot/${DOMAIN}

# 1. Bersihkan file bawaan aaPanel (termasuk .user.ini yang terkunci chattr +i)
sudo chattr -i .user.ini 2>/dev/null || true
sudo rm -rf .user.ini index.html 404.html .htaccess

# 2. Clone HaramainOS
sudo git clone https://github.com/arounduslivelife/haramainos.git .

# 3. Izinkan folder untuk Git & jalankan script setup otomatis
sudo git config --global --add safe.directory /www/wwwroot/${DOMAIN}
sudo COMPOSER_ALLOW_SUPERUSER=1 bash setup-aapanel.sh

# 4. Serahkan seluruh kepemilikan folder ke user web server (www)
sudo chown -R www:www /www/wwwroot/${DOMAIN}
```

### Antisipasi Masalah pada Tahap 3

| Pesan Error yang Muncul | Penyebab | Solusi Cepat |
|---|---|---|
| `/.git: Permission denied` | Login SSH memakai user non-root tanpa `sudo` | Gunakan `sudo` di depan `git`, `bash`, dan `chown` (seperti contoh di atas). |
| `destination path '.' already exists and is not an empty directory` | Masih ada file tersembunyi `.user.ini` atau `.htaccess` bawaan aaPanel | Jalankan `sudo chattr -i .user.ini 2>/dev/null; sudo rm -rf .user.ini * .[!.]*` lalu ulangi `git clone`. |
| `detected dubious ownership in repository` | Git dijalankan sebagai `root`/`sudo` pada folder milik user lain | Jalankan `sudo git config --global --add safe.directory /www/wwwroot/DOMAIN_KLIEN`. |
| `ext-fileinfo is missing` | `php-cli.ini` belum memuat `fileinfo.so` | Ulangi langkah **1.2 poin 3**, lalu jalankan ulang `setup-aapanel.sh`. |

---

## Tahap 4 — Jalankan Setup Wizard (Web Installer) di Browser

1. Buka **`https://DOMAIN_KLIEN/install`** di browser.
2. **Langkah 1 — Cek Server:** pastikan seluruh indikator PHP, ekstensi, dan izin tulis folder berstatus **`✓`** → klik **Lanjut**.
3. **Langkah 2 — Database:**
   - Pilih driver (`MariaDB` / `MySQL`), Host `127.0.0.1`, Port `3306`.
   - Masukkan **Nama Database, Username, & Password** klien → klik **Tes Koneksi Database** sampai muncul pesan sukses → klik **Lanjut**.
4. **Langkah 3 — Identitas Travel & Akun Admin:**
   - Isi **Nama Travel**, pastikan **URL Aplikasi** sudah `https://DOMAIN_KLIEN`.
   - Buat **Nama, Email, dan Password Admin** → klik **Install Sekarang**.
5. Setelah selesai, sistem otomatis:
   - Menulis `.env` mode produksi (`APP_ENV=production`, `APP_DEBUG=false`).
   - Membuat symlink `public/storage`.
   - Menjalankan migrasi seluruh tabel & mengisi **hanya data default** (COA, Kas/Bank, Jenis Biaya, 18 Item Perlengkapan Default, 7 Dokumen, 3 Kantor Imigrasi Default, & Akun Admin).
   - Membuat file kunci `storage/installed` sehingga `/install` **terkunci permanen** dan langsung mengarahkan ke `/login`.

### Antisipasi Masalah pada Tahap 4

| Masalah | Penyebab | Solusi Cepat |
|---|---|---|
| `Not Found (Apache Port 443)` | `DocumentRoot` Port 443 belum mengarah ke `/public` | Jalankan blok perbaikan Apache pada **Tahap 2** (`sed` + `httpd reload`). |
| `Tes Koneksi Database` gagal (`Access denied` / `Connection refused`) | Salah password DB, user DB tidak diberi akses `127.0.0.1`/`localhost`, atau MySQL mati | Cek `sudo /etc/init.d/mysqld status`, cek ulang kredensial di aaPanel → Databases, coba ganti Host ke `localhost`. |
| Gambar/Logo tidak tampil setelah login | Symlink `public/storage` belum terbuat | Jalankan `cd /www/wwwroot/DOMAIN_KLIEN && sudo -u www /www/server/php/83/bin/php artisan storage:link`. |
| Halaman `/install` perlu diulang karena salah input | File kunci `storage/installed` sudah terlanjur terbuat | Hapus kunci sementara dengan `sudo rm -f /www/wwwroot/DOMAIN_KLIEN/storage/installed`, lalu buka ulang `/install`. |

---

## Tahap 5 — Checklist Verifikasi Pasca-Instalasi (Serah Terima ke Klien)

Sebelum menyerahkan akses ke klien, pastikan 5 hal ini berjalan normal:

1. **Login Admin:** Berhasil masuk di `https://DOMAIN_KLIEN/login` (URL sudah `https://` tanpa peringatan *mixed content*).
2. **Identitas & Logo:** Masuk ke **Pengaturan & User** (`/settings`), unggah logo travel, isi PPIU, alamat, nama direktur, dan pastikan logo langsung tampil di Sidebar & halaman Login.
3. **Pembaruan Sistem HaramainOS:** Di halaman **Pengaturan & User**, klik **Periksa Pembaruan** — pastikan sistem merespons normal (tanpa error permission).
   > Jika tombol **Periksa Pembaruan** gagal karena izin git oleh user `www`, jalankan sekali di terminal VPS:
   > ```bash
   > sudo chown -R www:www /www/wwwroot/DOMAIN_KLIEN
   > sudo -u www git config --global --add safe.directory /www/wwwroot/DOMAIN_KLIEN
   > ```
4. **Cetak Chrome:** Coba buat 1 paket / registrasi uji coba atau buka **Laporan → Cetak Chrome** untuk memastikan dialog cetak muncul normal.
5. **Bersihkan Data Uji Coba (jika sempat testing):** Gunakan tombol **Kosongkan Data Transaksi (Reset ke Data Default)** di bagian paling bawah **Pengaturan & User** agar klien menerima database bersih 100%.
