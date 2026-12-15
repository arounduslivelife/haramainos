# Blueprint & Spesifikasi Aplikasi Pendataan Umroh — HaramainOS

Dokumen ini adalah acuan utama pengembangan **HaramainOS** (Aplikasi Pendataan, Perlengkapan, & Keuangan Travel Umroh/Haji).

---

## 1. Informasi Proyek & Arsitektur

- **Nama Aplikasi:** HaramainOS (dapat diubah melalui menu Pengaturan)
- **Repository Git:** `https://github.com/arounduslivelife/haramainos`
- **Alur Pengembangan & Deploy:**
  - Pengembangan & pengujian di **localhost (laptop)** → push ke **GitHub** → `git pull` ke **VPS**.
  - File `.env` **wajib di-ignore di `.gitignore`** agar kredensial database & `APP_KEY` tidak pernah masuk ke repository publik.
- **Stack Teknologi:**
  - **Web Server:** Apache (`.htaccess` standar Laravel)
  - **Backend:** Laravel 11/12 (kompatibel PHP 8.2+ agar sinkron antara PHP lokal dan VPS)
  - **Database:** MariaDB / MySQL (konfigurasi melalui `.env` atau Web Installer `/install`)
  - **Frontend:** Blade + Tailwind CSS + Alpine.js (asset di-build dengan Vite, tanpa perlu menjalankan proses Node.js di VPS)
  - **OCR KTP:** **Tesseract.js** (client-side di browser, gratis tanpa biaya API, dapat berjalan offline) + parser teks KTP Indonesia + preview foto + input tetap bisa diedit manual
  - **Cetak & Export:** `barryvdh/laravel-dompdf` (PDF) & export CSV/Excel untuk Manifest
  - **Format Mata Uang:** **Rupiah (IDR)** dengan **separator ribuan otomatis** (misal `25.000.000`) pada tampilan maupun saat mengetik di form input.

---

## 2. Aturan Bisnis Utama (Hasil Diskusi)

1. **Hak Akses & Audit Trail:**
   - Struktur `role` tetap disiapkan di tabel `users`, namun untuk tahap awal semua pengguna memakai role `admin`.
   - **WAJIB ada Activity Log untuk SETIAP aktivitas user** (login/logout, tambah, ubah, hapus, ganti paket, serah terima, pembayaran, kas keluar, cetak/export, perubahan pengaturan), lengkap dengan `user_id`, waktu, modul, deskripsi, snapshot `old_values` & `new_values` (JSON), IP address, dan user agent.
2. **Data Jemaah & Historical Tracking Paspor:**
   - Entitas jemaah berbasis **NIK (unik)** dan dilengkapi kolom **No. KK** (disiapkan agar ke depan jemaah dapat dikelompokkan per keluarga).
   - Tabel **Paspor dipisah** (`pilgrim_passports`) dengan masa berlaku dan flag `is_active`.
   - Transaksi baru merujuk pada paspor aktif saat itu; jika jemaah memperbarui paspor di kemudian hari, transaksi lama tetap terikat pada paspor lama demi integritas audit tanpa duplikasi data pribadi.
   - Mendukung **OCR KTP** lokal di browser; foto KTP ikut tersimpan di profil jemaah.
3. **Transaksi Pendaftaran & Paket:**
   - Pendaftaran dilakukan **per jemaah untuk 1 paket**.
   - Setiap paket memiliki **tipe kamar bawaan** (misal Quad) dan daftar perlengkapan bawaan.
   - **Equipment terbagi 2 jenis:**
     - **Berstok (Fisik):** Koper, kain ihram, mukena, syal, buku doa, dll. Menggunakan perhitungan **HPP Rata-rata (Moving Average)**. Saat transaksi, admin menentukan per item apakah **Stok Perusahaan** (kena HPP & potong stok saat diambil) atau **Milik Sendiri** (tidak kena HPP & tidak perlu diambil).
     - **Non-Stok (Layanan / Add-on):** Termasuk **Upgrade Kamar** (Triple / Double). Saat transaksi, admin menanyakan apakah jemaah ingin upgrade kamar; jika tidak maka ikut kamar bawaan paket, jika ya maka otomatis menambah harga tagihan transaksi.
   - **Penyesuaian Harga:** Menggunakan **kolom diskon** (fleksibel sesuai kebijakan owner).
   - **Checklist Kelengkapan Dokumen:** Tersedia checklist dokumen persyaratan per transaksi (KTP, KK, Paspor, Buku Nikah/Akta Lahir, Vaksin, Pas Foto, Visa, dll.) beserta upload berkas untuk pengecekan kelengkapan.
   - **Tidak Ada Cancel / Refund:** Yang didukung hanya fitur **Ganti Paket (Reschedule)** — pembayaran yang sudah masuk dan riwayat perlengkapan yang sudah diambil otomatis ikut terbawa, sisa tagihan menyesuaikan harga paket baru, dan perubahan dicatat di riwayat ganti paket + Activity Log.
4. **Serah Terima Perlengkapan Parsial:**
   - Memiliki **menu khusus dan form khusus** bukti pengambilan perlengkapan.
   - Fleksibel dapat diambil kapan saja setelah terdaftar (tidak terikat syarat lunas).
   - Mendukung pengambilan bertahap per kunjungan (misal hari ini koper, besok kain ihram).
   - Setiap kunjungan menghasilkan **Tiket Serah Terima** yang mencatat tanggal/waktu, item spesifik yang diambil, petugas yang menyerahkan, dan **foto bukti penyerahan** (cukup foto, tanpa tanda tangan digital) yang tertaut ke profil/transaksi jemaah.
   - Status perlengkapan jemaah otomatis bergerak: `Belum Diambil` → `Sebagian` → `Lengkap`.
5. **Keuangan, Pembayaran & Akuntansi (COA):**
   - **Pembayaran Bertahap (DP / Cicilan / Pelunasan):** Berbasis tagihan & piutang. DP/cicilan dicatat ke **Uang Muka Jemaah (Liabilitas)**, dan baru diakui sebagai **Pendapatan Paket** saat paket dinyatakan berangkat/selesai agar margin tetap valid.
   - **Kas Keluar per Paket:** Admin dapat mencatat pengeluaran biaya paket (tiket pesawat, hotel, visa, muthowif, bus, handling, dll.) langsung saat kas keluar, dan **admin bisa menambah master Jenis Biaya** baru yang ditautkan ke COA.
   - **Master COA & Jenis Pembayaran:**
     - COA dibuat lengkap standar travel umroh dan admin bisa menambah akun COA baru (misal *Bank Majalengka*).
     - Master **Jenis Pembayaran** (Kas Tunai, Bank BRI, Bank BSI, dll.) ditautkan (`coa_id`) ke COA terkait agar jurnal otomatis berjalan di balik layar.
     - **UX COA Ramah Admin Awam:** Tampilan COA menggunakan **pohon kategori / folder bertingkat** (bukan tabel datar panjang). Saat menambah akun baru, admin cukup pilih grup induk dan isi nama akun — kode akun & aturan debit/kredit ditentukan sistem di balik layar.
6. **Cetak & Export Tahap Awal:**
   - **Kwitansi Pembayaran** (PDF)
   - **Bukti DP** (PDF)
   - **Bukti Pengambilan / Serah Terima Perlengkapan** beserta fotonya (PDF)
   - **Manifest Keberangkatan per Paket** (PDF & Excel/CSV)
7. **Roadmap Fase Berikutnya (Struktur Disiapkan Sejak Awal):**
   - Sistem **Agen / Referal** (komisi persentase dari harga paket).
   - Mekanisme **Utang Vendor** (pencatatan tagihan vendor lalu pembayaran bertahap).
   - Pemisahan role detail (Owner, Admin Pendaftaran, Staf Gudang, Keuangan) & pengelompokan keluarga otomatis via No. KK.

---

## 3. Mekanisme Easy Install (Web Installer & Data Bawaan)

Aplikasi dapat di-install dengan mudah di komputer lokal maupun VPS tanpa import SQL manual:

1. **Middleware Deteksi Instalasi:** Jika file `storage/installed` belum ada, seluruh route otomatis diarahkan ke `/install`.
2. **Step 1 — Cek Kebutuhan Server:** Memvalidasi versi PHP (>= 8.2), ekstensi (`pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `openssl`), serta izin tulis `storage/` dan `bootstrap/cache/`.
3. **Step 2 — Konfigurasi Aplikasi & Database:** Form Nama Travel, App URL, DB Host, Port, DB Name, DB User, DB Password + tombol **Tes Koneksi Database**.
4. **Step 3 — Akun Admin & Inisiasi Database:** Form akun Admin awal (nama, email, password) + tombol **Install & Inisiasi Database** yang otomatis:
   - Menulis `.env` dan generate `APP_KEY`.
   - Menjalankan `migrate --force`.
   - Menjalankan `InitialDataSeeder` (idempotent) yang mengisi:
     - **Default User Admin** (dari input form atau fallback default).
     - **Pengaturan Default Travel** (nama, alamat, telepon, prefix nomor dokumen).
     - **Master COA Lengkap** (struktur pohon: `1-Aset`, `2-Kewajiban`, `3-Ekuitas`, `4-Pendapatan`, `5-HPP & Beban`).
     - **Master Jenis Pembayaran Default:** Kas Tunai, Transfer Bank BRI, Transfer Bank BSI (terhubung ke COA).
     - **Master Jenis Biaya Paket Default:** Tiket Pesawat, Hotel Makkah/Madinah, Visa Umroh, Muthowif, Transportasi/Bus, Handling & Lounge (terhubung ke COA).
     - **Master Checklist Dokumen Default:** KTP, Kartu Keluarga (KK), Paspor Asli, Buku Nikah / Akta Lahir, Sertifikat Vaksin Meningitis, Pas Foto 4x6, Visa Umroh.
     - **Master Equipment Default:**
       - *Berstok:* Koper Bagasi, Koper Kabin, Kain Ihram, Mukena, Syal/Seragam, Buku Doa.
       - *Non-Stok:* Upgrade Kamar Triple, Upgrade Kamar Double.
   - Membuat file penanda `storage/installed` untuk mengunci `/install` secara permanen.

---

## 4. Skema Database MariaDB Lengkap

### A. Sistem, Pengaturan & Audit Log
1. **`users`**: `id`, `name`, `email (unique)`, `password`, `role (default: 'admin')`, `is_active`, `remember_token`, `timestamps`.
2. **`settings`**: `id`, `key (unique)`, `value (text)`, `timestamps`.
3. **`activity_logs`**: `id`, `user_id (FK nullable)`, `action` (`create|update|delete|login|logout|switch_package|handover|payment|print|export`), `module`, `subject_type`, `subject_id`, `description`, `old_values (json nullable)`, `new_values (json nullable)`, `ip_address`, `user_agent`, `created_at`.

### B. Akuntansi (COA & Jurnal Otomatis)
4. **`chart_of_accounts`**: `id`, `parent_id (FK self nullable)`, `code (unique)`, `name`, `category` (`asset|liability|equity|revenue|expense`), `normal_balance` (`debit|credit`), `is_header (bool)`, `is_system (bool)`, `is_active (bool)`, `timestamps`.
5. **`payment_methods`**: `id`, `name`, `account_number (nullable)`, `account_holder (nullable)`, `coa_id (FK chart_of_accounts)`, `is_active (bool)`, `timestamps`.
6. **`journal_entries`**: `id`, `journal_no (unique)`, `entry_date`, `reference_type`, `reference_id`, `description`, `created_by (FK users)`, `timestamps`.
7. **`journal_lines`**: `id`, `journal_entry_id (FK)`, `coa_id (FK)`, `debit (decimal 15,2)`, `credit (decimal 15,2)`, `memo (nullable)`, `timestamps`.

### C. Master Operasional
8. **`packages`**: `id`, `code (unique)`, `name`, `type` (`umroh|haji`), `departure_date`, `return_date (nullable)`, `quota`, `base_price (decimal 15,2)`, `default_room_type` (`quad|triple|double`), `status` (`open|departed|completed`), `description (nullable)`, `timestamps`.
9. **`equipment_items`**: `id`, `code (unique)`, `name`, `item_type` (`stocked|non_stocked`), `stock_qty (int default 0)`, `avg_hpp (decimal 15,2 default 0)`, `selling_price (decimal 15,2 default 0)`, `is_active (bool)`, `timestamps`.
10. **`package_equipments`**: `id`, `package_id (FK)`, `equipment_item_id (FK)`, `is_default_included (bool)`, `default_qty (int default 1)`, `timestamps`.
11. **`stock_movements`**: `id`, `equipment_item_id (FK)`, `movement_type` (`purchase_in|handover_out|adjustment`), `qty (int)`, `unit_cost (decimal 15,2)`, `total_cost (decimal 15,2)`, `avg_hpp_after (decimal 15,2)`, `payment_method_id (FK nullable)`, `reference_type (nullable)`, `reference_id (nullable)`, `movement_date`, `notes (nullable)`, `created_by (FK users)`, `timestamps`.
12. **`document_types`**: `id`, `name`, `is_required (bool)`, `is_active (bool)`, `timestamps`.
13. **`expense_types`**: `id`, `name`, `coa_id (FK chart_of_accounts)`, `is_active (bool)`, `timestamps`.

### D. Jemaah & Paspor (Historical Tracking)
14. **`pilgrims`**: `id`, `nik (unique, 16 char)`, `no_kk (nullable, indexed)`, `full_name`, `gender` (`L|P`), `birth_place (nullable)`, `birth_date (nullable)`, `address (text nullable)`, `phone (nullable)`, `ktp_photo_path (nullable)`, `notes (nullable)`, `timestamps`.
15. **`pilgrim_passports`**: `id`, `pilgrim_id (FK)`, `passport_number (indexed)`, `issuing_office (nullable)`, `issue_date (nullable)`, `expiry_date (nullable)`, `is_active (bool default true)`, `photo_path (nullable)`, `timestamps`.

### E. Transaksi, Checklist Dokumen, Ganti Paket & Serah Terima
16. **`registrations`**: `id`, `registration_no (unique)`, `package_id (FK)`, `pilgrim_id (FK)`, `pilgrim_passport_id (FK nullable)`, `room_type`, `base_price (decimal 15,2)`, `addon_total (decimal 15,2 default 0)`, `discount_amount (decimal 15,2 default 0)`, `total_price (decimal 15,2)`, `total_paid (decimal 15,2 default 0)`, `remaining_balance (decimal 15,2)`, `payment_status` (`unpaid|dp|partial|paid`), `equipment_status` (`pending|partial|completed`), `status` (`active|departed`), `registered_by (FK users)`, `notes (nullable)`, `timestamps`.
17. **`registration_equipments`**: `id`, `registration_id (FK)`, `equipment_item_id (FK)`, `ownership` (`company|self`), `qty_required (int)`, `qty_handed_over (int default 0)`, `unit_hpp (decimal 15,2 default 0)`, `extra_price (decimal 15,2 default 0)`, `timestamps`.
18. **`registration_documents`**: `id`, `registration_id (FK)`, `document_type_id (FK)`, `is_submitted (bool default false)`, `file_path (nullable)`, `submitted_at (nullable)`, `verified_by (FK users nullable)`, `notes (nullable)`, `timestamps`.
19. **`registration_package_histories`**: `id`, `registration_id (FK)`, `old_package_id (FK)`, `new_package_id (FK)`, `old_total_price (decimal 15,2)`, `new_total_price (decimal 15,2)`, `reason (nullable)`, `changed_by (FK users)`, `changed_at`, `timestamps`.
20. **`equipment_handovers`**: `id`, `handover_no (unique)`, `registration_id (FK)`, `handover_date`, `handed_by (FK users)`, `receiver_name (nullable)`, `photo_path`, `notes (nullable)`, `timestamps`.
21. **`equipment_handover_items`**: `id`, `equipment_handover_id (FK)`, `registration_equipment_id (FK)`, `equipment_item_id (FK)`, `qty`, `unit_hpp_snapshot (decimal 15,2)`, `timestamps`.

### F. Keuangan (Pembayaran & Biaya Paket)
22. **`payments`**: `id`, `receipt_no (unique)`, `registration_id (FK)`, `payment_type` (`dp|installment|full`), `payment_date`, `amount (decimal 15,2)`, `payment_method_id (FK)`, `proof_photo_path (nullable)`, `notes (nullable)`, `received_by (FK users)`, `timestamps`.
23. **`package_expenses`**: `id`, `expense_no (unique)`, `package_id (FK)`, `expense_type_id (FK)`, `expense_date`, `amount (decimal 15,2)`, `payment_method_id (FK)`, `vendor_name (nullable)`, `proof_photo_path (nullable)`, `notes (nullable)`, `created_by (FK users)`, `timestamps`.

---

## 5. Aturan Jurnal Otomatis

1. **Pembelian Stok Perlengkapan (`purchase_in`):**
   - Hitung HPP baru: `avg_hpp_baru = ((stok_lama * avg_hpp_lama) + (qty_masuk * harga_beli)) / (stok_lama + qty_masuk)`
   - Jurnal: `Dr Persediaan Perlengkapan` / `Cr Kas atau Bank`
2. **Pembayaran Jemaah (DP / Cicilan / Pelunasan):**
   - Jurnal: `Dr Kas atau Bank (payment_method.coa_id)` / `Cr Uang Muka Jemaah`
3. **Serah Terima Perlengkapan (Item Berstok Milik Perusahaan):**
   - Kurangi `stock_qty` dan tambah `qty_handed_over`.
   - Jurnal: `Dr HPP Perlengkapan Jemaah` / `Cr Persediaan Perlengkapan` (sebesar `qty * avg_hpp`)
4. **Kas Keluar Biaya Paket:**
   - Jurnal: `Dr Beban/HPP Paket (expense_type.coa_id)` / `Cr Kas atau Bank (payment_method.coa_id)`
5. **Keberangkatan Paket (`status = departed/completed`):**
   - Akui pendapatan seluruh jemaah aktif di paket tersebut:
   - Jurnal: `Dr Uang Muka Jemaah` / `Cr Pendapatan Paket Umroh` (+ `Cr Pendapatan Upgrade Kamar` jika ada add-on).

---

## 6. Prinsip Desain Responsif (Desktop & Mobile)

- **Mobile-First Layout (Tailwind CSS + Alpine.js):**
  - **Desktop (`>= 1024px`):** Sidebar kiri tetap (*fixed sidebar*) + area kerja lebar dengan tabel lengkap dan aksi cepat.
  - **Mobile (`< 1024px`):** Sidebar berubah menjadi **Slide-over Drawer** + **Bottom Navigation Bar** untuk 4 menu tersering (*Dashboard, Transaksi, Serah Terima, Bayar*) agar mudah dijangkau ibu jari.
- **Tabel Adaptif (Table-to-Card):** Di layar desktop tampil sebagai tabel ringkas; di layar HP otomatis berubah menjadi **kartu (card list)** yang mudah dibaca tanpa scroll horizontal yang membingungkan.
- **Kamera Langsung di HP (`capture="environment"`):** Input foto pada **OCR KTP**, **Bukti Serah Terima Perlengkapan**, dan **Bukti Transfer** otomatis membuka kamera belakang saat diakses dari HP, dan membuka file picker saat di desktop — dilengkapi kompresi gambar otomatis di sisi klien agar hemat penyimpanan server.
- **Input Ramah Sentuhan:** Tombol minimal tinggi `44px`, input nominal otomatis memakai `inputmode="numeric"` (memunculkan keyboard angka di HP) dengan format separator ribuan real-time.
- **Sticky Action Bar:** Tombol aksi utama (*Simpan Transaksi*, *Cetak Kwitansi*, *Buat Serah Terima*) tetap menempel di bagian bawah pada tampilan mobile agar admin tidak perlu scroll jauh.

---

## 7. Tahapan Implementasi

1. **Tahap 1 — Fondasi & Easy Install:** Init proyek Laravel di `f:\htdocs\umrohin`, init Git + remote GitHub, buat Migrations + `InitialDataSeeder`, Web Installer (`/install`), Auth, Layout Responsif Desktop/Mobile, dan sistem Activity Log otomatis.
2. **Tahap 2 — Master Data & COA:** Pohon Folder COA, Jenis Pembayaran ↔ COA, Jenis Biaya ↔ COA, Master Dokumen, Master Equipment (Berstok + Stok Masuk HPP Rata-rata & Non-Stok), serta Master Paket.
3. **Tahap 3 — Jemaah & Transaksi:** Data Jemaah + OCR KTP (Tesseract.js) + Historical Tracking Paspor, Form Transaksi Pendaftaran (Perlengkapan + Upgrade Kamar + Diskon), Checklist Dokumen, dan Ganti Paket.
4. **Tahap 4 — Serah Terima & Keuangan:** Menu & Form khusus Serah Terima Parsial + Foto Bukti (support kamera HP), Terima Pembayaran DP/Cicilan + Jurnal Otomatis, Kas Keluar per Paket, dan Proses Keberangkatan.
5. **Tahap 5 — Cetak, Laporan & Uji Coba:** Kwitansi Pembayaran, Bukti DP, Bukti Serah Terima (+ Foto), Manifest (PDF/Excel), Laporan Laba/Rugi per Paket & Arus Kas, serta pengujian menyeluruh desktop & mobile.

