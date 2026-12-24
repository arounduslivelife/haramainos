# Peta Halaman (Sitemap) & Audit Koneksi Antar Halaman — HaramainOS

> **Tanggal Audit:** 14 Desember 2026  
> **Cakupan:** Seluruh route aktif pada [routes/web.php](../routes/web.php), template Blade (`resources/views`), endpoint JSON/AJAX, halaman cetak Chrome (`ChromePrint`), dan export CSV/XLSM.

---

## 1. Ringkasan Hasil Pemeriksaan

| Aspek Pemeriksaan | Hasil | Keterangan |
|---|---|---|
| **Halaman Utama (`GET`)** | **33 / 33 (`HTTP 200`)** | 0 error (`4xx`/`5xx`) pada seluruh halaman publik, operasional, laporan, master data, dan sistem. |
| **Halaman Cetak Chrome (`print/*`)** | **14 / 14 (`HTTP 200`)** | Seluruh cetak kwitansi, formulir, serah terima, manifest, dan surat paspor menggunakan `ChromePrint` (`window.print()`). |
| **Endpoint Laporan 6 Tab** | **18 / 18 (`HTTP 200`)** | 6 endpoint JSON (`/reports/data/{tab}`), 6 Cetak Chrome (`/reports/print/{tab}`), dan 6 Export CSV (`/reports/csv/{tab}`). |
| **Integritas Link Blade (`route(...)`)** | **0 Broken Link** *(pada halaman aktif)* | 36 file Blade aktif valid. Hanya file bawaan Laravel `welcome.blade.php` (tidak dipakai) yang masih mereferensikan `route('register')`. |
| **Halaman Legacy / Orphan** | **1 Halaman** | `/master/document-types` (`document-types.index`) tidak lagi ditautkan di sidebar karena dokumen sudah terintegrasi ke **Equipment & Dokumen** (`/master/equipment`). |

---

## 2. Diagram Koneksi Antar Halaman

```mermaid
flowchart LR
    LOGIN["Login (/login)"] --> DASH["Dashboard (/dashboard)"]

    subgraph UTAMA["Utama"]
        DASH -->|"Klik Paket Aktif"| MON["Popup Monitor Paket"]
        DASH -->|"Klik Tabungan"| SAVM["Popup Saldo Tabungan"]
        DASH -->|"Pencarian Cepat NIK"| Q360["Popup Ringkasan 360 Jemaah"]
    end

    subgraph TRANSAKSI["Transaksi & Input"]
        REG["Registrasi Jemaah (/registrations)"]
        REG_C["Form Registrasi (/registrations/create)"]
        REG_S["Detail Registrasi (/registrations/{id})"]
        OPS["Operasional Paket (/operations)"]
        PIL["Data Jemaah & Paspor (/pilgrims)"]
        PIL_S["Profil Jemaah (/pilgrims/{id})"]
        HND["Serah Terima Barang (/handovers)"]
        PUR["Pembelian (/purchases)"]
        PAY["Kwitansi (/payments)"]
        EXP["Input Biaya Paket (/expenses)"]
        JRN["Input Jurnal Umum (/journals)"]
    end

    subgraph LAPORAN["Laporan & Output"]
        INV["Inventori In/Out (/inventory)"]
        REP["Laporan 6 Tab (/reports)"]
        LOG["Log Aktivitas (/activity-logs)"]
    end

    subgraph MASTER["Master Data & Sistem"]
        PKG["Paket Umroh & Haji (/master/packages)"]
        EQP["Equipment & Dokumen (/master/equipment)"]
        SUP["Master Supplier (/master/suppliers)"]
        PM["Kas & Jenis Bayar (/master/payment-methods)"]
        ET["Jenis Biaya Paket (/master/expense-types)"]
        COA["Daftar Akun COA (/master/coa)"]
        SET["Pengaturan & User (/settings)"]
    end

    subgraph OUTPUT["Cetak Chrome & Export"]
        PRINT["Chrome Print (print/* & reports/print/*)"]
        EXPORT["Export CSV / XLSM (SISKOPATUH, Maskapai, Laporan)"]
        WA["Tautan Publik Kwitansi WA (/share/payment/{id}?token=...)"]
    end

    MON --> REG_S
    MON --> PIL_S
    MON --> OPS
    SAVM --> PIL_S
    SAVM --> PAY
    SAVM --> REG_C
    SAVM --> REG_S
    Q360 --> REG_S
    Q360 --> PIL_S
    Q360 --> PAY
    Q360 --> REG_C

    REG --> REG_C
    REG --> REG_S
    REG_C -->|"Belum Pilih Paket"| PAY
    REG_C -->|"Pilih Paket"| REG_S
    REG_S --> PAY
    REG_S --> HND
    REG_S --> PIL_S
    REG_S --> PRINT

    PIL --> PIL_S
    PIL_S --> REG_C
    PIL_S --> REG_S
    PIL_S --> PAY

    OPS --> PRINT
    OPS --> EXPORT
    PAY --> PRINT
    PAY --> WA
    HND --> PRINT
    PUR --> INV
    PUR --> EQP
    EXP --> REP
    JRN --> REP

    REP --> REG_S
    REP --> PAY
    REP --> PIL_S
    REP --> OPS
    REP --> PRINT
    REP --> EXPORT
```

---

## 3. Daftar Lengkap Seluruh Halaman & Route

### A. Akses Publik & Installer

| No | Nama Halaman | Method & URL | Route Name | Status Audit | Keterangan |
|---|---|---|---|---|---|
| 1 | Web Installer | `GET /install` | `install.index` | Aktif sebelum install | Hanya dapat diakses jika `storage/installed` belum ada. |
| 2 | Redirect Root | `GET /` | *(closure)* | `302` | Redirect ke `/dashboard` jika login, atau `/login` jika guest. |
| 3 | Login | `GET /login` | `login` | `HTTP 200` | Menggunakan logo perusahaan (`<x-company-logo />`). |
| 4 | Kwitansi Publik (Share WA) | `GET /share/payment/{payment}?token=...` | `share.payment` | `HTTP 200` | Tautan publik bertoken HMAC (tanpa login) dengan tombol **Cetak / Simpan PDF**. |

---

### B. Utama (Dashboard)

| No | Nama Halaman / Endpoint | URL | Route Name | Status Audit | Keterangan |
|---|---|---|---|---|---|
| 5 | Dashboard | `GET /dashboard` | `dashboard` | `HTTP 200` | Search bar cepat NIK, kartu ringkasan, galeri brosur Paket Aktif, popup Tabungan, jadwal terdekat, log terbaru. |
| 6 | Quick Search NIK/Jemaah *(JSON)* | `GET /dashboard/quick-search` | `dashboard.quick-search` | `HTTP 200` | Live search berdasarkan NIK, Nama, No. KK, No. HP, No. Paspor. |
| 7 | Ringkasan 360° Jemaah *(JSON)* | `GET /dashboard/pilgrims/{pilgrim}/summary` | `dashboard.pilgrim-summary` | `HTTP 200` | Data popup 360° (identitas, paspor, keluarga se-KK, paket, dokumen, tabungan). |
| 8 | Monitor Paket Aktif *(JSON)* | `GET /dashboard/packages/{package}/monitor` | `dashboard.package-monitor` | `HTTP 200` | Daftar jemaah per paket, indikator `✓`/`!`, anomali, highlight KK. |

---

### C. Transaksi & Input

| No | Nama Halaman | URL | Route Name | Status Audit | Terhubung Ke |
|---|---|---|---|---|---|
| 9 | Daftar Registrasi Jemaah | `GET /registrations` | `registrations.index` | `HTTP 200` | `registrations.create`, `registrations.show`, `pilgrims.show`, blok jemaah belum pilih paket (Tabungan). |
| 10 | Form Registrasi Jemaah | `GET /registrations/create` | `registrations.create` | `HTTP 200` | Live search NIK/Nama (`pilgrims.search`), OCR KTP (`ocr.scan`), foto dokumen kamera/galeri, pilih paket / tabungan. |
| 11 | Detail Registrasi | `GET /registrations/{registration}` | `registrations.show` | `HTTP 200` | Checklist dokumen + kamera/galeri, tautkan paspor, ganti paket, ubah tipe kamar (`registrations.room-type.update`), modal **Surat Pernyataan Kesehatan** (`registrations.health-declaration.save`), `payments.create`, `handovers.create`, `print.registration` (2 halaman: Formulir + Pernyataan Kesehatan), `print.payment`, `print.handover`. |
| 12 | Operasional Paket | `GET /operations` | `operations.index` | `HTTP 200` | 4 tab (Room & Seat, ID Card & Koper, Vaksin, Easy Passport) + dropdown Cetak & Export (14 endpoint). |
| 13 | Data Jemaah & Paspor | `GET /pilgrims` | `pilgrims.index` | `HTTP 200` | `pilgrims.create`, `pilgrims.show`, `registrations.create`, **Import Data Historis `.xlsm` (SISKOPATUH) & `.xlsx`** (`pilgrims.import-template`, `pilgrims.import-xlsx`) (total transaksi termasuk mutasi tabungan). |
| 14 | Tambah Jemaah | `GET /pilgrims/create` | `pilgrims.create` | `HTTP 200` | OCR KTP, input paspor awal. |
| 15 | Profil & Riwayat Jemaah | `GET /pilgrims/{pilgrim}` | `pilgrims.show` | `HTTP 200` | `pilgrims.edit`, riwayat paspor (OCR/tambah/aktifkan), riwayat registrasi (`registrations.show`), saldo & mutasi tabungan. |
| 16 | Edit Jemaah | `GET /pilgrims/{pilgrim}/edit` | `pilgrims.edit` | `HTTP 200` | Kembali ke `pilgrims.show`. |
| 17 | Serah Terima Barang | `GET /handovers` | `handovers.index` | `HTTP 200` | `handovers.create`, `handovers.show`, `print.handover`. |
| 18 | Form Serah Terima Barang | `GET /handovers/create` | `handovers.create` | `HTTP 200` | Serah terima parsial + upload/foto bukti serah terima. |
| 19 | Detail Serah Terima | `GET /handovers/{handover}` | `handovers.show` | Aktif | `registrations.show`, `print.handover`. |
| 20 | Pembelian | `GET /purchases` | `purchases.index` | `HTTP 200` | `purchases.create`, `purchases.show`. |
| 21 | Form Faktur Pembelian | `GET /purchases/create` | `purchases.create` | `HTTP 200` | Multi-item barang gudang, update stok & HPP rata-rata, jurnal otomatis. |
| 22 | Detail Faktur Pembelian | `GET /purchases/{purchase}` | `purchases.show` | Aktif | Rincian item pembelian & supplier. |
| 23 | Daftar Kwitansi | `GET /payments` | `payments.index` | `HTTP 200` | `payments.create`, `registrations.show`, `print.payment`, tombol **Kirim WA** (`share.payment`). |
| 24 | Buat Kwitansi (Multi-Jemaah) | `GET /payments/create` | `payments.create` | `HTTP 200` | Input nama pembayar manual, alokasi multi-jemaah (paket / tabungan), jurnal otomatis. |
| 25 | Input Biaya Paket | `GET /expenses` | `expenses.index` | `HTTP 200` | Input kas keluar biaya langsung paket (tiket, hotel, visa, muthowif, dll). |
| 26 | Input Jurnal Umum | `GET /journals` | `journals.index` | `HTTP 200` | `journals.create` (Biaya Kantor, Saldo Awal Kas, Mutasi Kas/Bank, Jurnal Manual). |
| 27 | Form Jurnal Umum | `GET /journals/create` | `journals.create` | Aktif | 4 tab input jurnal akuntansi. |

---

### D. Laporan & Output

| No | Nama Halaman | URL | Route Name | Status Audit | Keterangan |
|---|---|---|---|---|---|
| 28 | Inventori (In / Out) | `GET /inventory` | `inventory.index` | `HTTP 200` | Mutasi stok masuk (pembelian) & keluar (serah terima jemaah), terhubung ke `equipment.show`. |
| 29 | Laporan (6 Tab Independen) | `GET /reports` | `reports.index` | `HTTP 200` | 6 Tab: **Kas & Bank**, **Laba Rugi**, **Piutang & Pembayaran**, **Tabungan Jemaah**, **Neraca & Buku Besar**, **Operasional & Manifest**. |
| 30 | Data JSON Laporan *(6 Tab)* | `GET /reports/data/{tab}` | `reports.data` | `HTTP 200` (6/6) | Filter independen per tab tanpa mereset tab lain. |
| 31 | Cetak Chrome Laporan *(6 Tab)* | `GET /reports/print/{tab}` | `reports.print` | `HTTP 200` (6/6) | Menggunakan `ChromePrint` (`window.print()`). |
| 32 | Export CSV Laporan *(6 Tab)* | `GET /reports/csv/{tab}` | `reports.csv` | `HTTP 200` (6/6) | Download CSV UTF-8 BOM mengikuti filter tab aktif. |
| 33 | Log Aktivitas | `GET /activity-logs` | `activity-logs.index` | `HTTP 200` | Audit trail seluruh aksi pengguna (create, update, print, export, login). |

---

### E. Master Data

| No | Nama Halaman | URL | Route Name | Status Audit | Keterangan |
|---|---|---|---|---|---|
| 34 | Paket Umroh & Haji | `GET /master/packages` | `packages.index` | `HTTP 200` | `packages.create`, `packages.edit`, aksi tandai berangkat (`packages.depart`), `operations.index`. |
| 35 | Buat Paket Baru | `GET /master/packages/create` | `packages.create` | `HTTP 200` | Upload banner brosur portrait, atur perlengkapan paket per gender. |
| 36 | Edit Paket | `GET /master/packages/{package}/edit` | `packages.edit` | `HTTP 200` | Edit harga, kuota, banner, perlengkapan paket. |
| 37 | Equipment & Dokumen | `GET /master/equipment` | `equipment.index` | `HTTP 200` | 18 item perlengkapan default (Pria/Wanita/Semua), 7 dokumen include paket, komponen upgradable. |
| 38 | Kartu Stok Equipment | `GET /master/equipment/{equipment}` | `equipment.show` | `HTTP 200` | Riwayat mutasi stok barang & tombol tambah stok pembelian cepat. |
| 39 | Master Supplier | `GET /master/suppliers` | `suppliers.index` | `HTTP 200` | CRUD vendor/supplier perlengkapan. |
| 40 | Kas & Jenis Pembayaran | `GET /master/payment-methods` | `payment-methods.index` | `HTTP 200` | Mapping metode bayar (Kas Tunai, BRI, BSI, Mandiri) ke akun COA `11xx`. |
| 41 | Jenis Biaya Paket | `GET /master/expense-types` | `expense-types.index` | `HTTP 200` | Mapping jenis biaya paket (Tiket, Hotel, Visa, dll) ke akun COA `51xx`. |
| 42 | Daftar Akun (COA) | `GET /master/coa` | `coa.index` | `HTTP 200` | Hierarki Chart of Accounts (`1xxx`–`5xxx`). |
| 43 | *(Legacy)* Master Dokumen | `GET /master/document-types` | `document-types.index` | `HTTP 200` *(Orphan)* | Tidak lagi ditautkan di sidebar; dokumen kini dikelola di `/master/equipment`. |

---

### F. Sistem

| No | Nama Halaman | URL | Route Name | Status Audit | Keterangan |
|---|---|---|---|---|---|
| 44 | Pusat Import Data (4 Tab) | `GET /import` | `import.index` | `HTTP 200` | 4 Tab terpusat: (1) Import Jemaah & Paket `.xlsm`/`.xlsx`, (2) Import Berkas Foto Massal multi-file (`POST /import/documents`), (3) Import Operasional Paket DOE/Seat/Roomlist/Usia (`POST /import/operational`), (4) Import Stok Awal Perlengkapan (`GET /import/stock-template`, `POST /import/stock`). |
| 45 | Pengaturan | `GET /settings` | `settings.index` | `HTTP 200` | 4 Tab responsif: Profil & Kop Surat, Surat & Imigrasi, OCR AI & Template `.xlsm`, serta Reset Data Transaksi. |
| 46 | Manajemen User | `GET /users` | `users.index` | `HTTP 200` | Menu terpisah untuk tambah user admin, pencarian, filter status, dan aktifkan/nonaktifkan akun (`POST /settings/users`, `/settings/users/{user}/toggle`). |
| 47 | Pembaruan Sistem | `GET /system-update` | `system-update.index` | `HTTP 200` | Menu terpisah untuk **Pembaruan Sistem HaramainOS** (`POST /settings/system-update/check` & `/apply`, status versi & database, changelog, dan langkah pembaruan). |

---

### G. Cetak Chrome & Export Dokumen (`print/*`)

| No | Dokumen | URL | Route Name | Format | Status Audit |
|---|---|---|---|---|---|
| 45 | Formulir Pendaftaran | `/print/registration/{registration}` | `print.registration` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 46 | Kwitansi Pembayaran | `/print/payment/{payment}` | `print.payment` | Chrome Print (A5 Landscape / A4) | `HTTP 200` |
| 47 | Bukti Serah Terima Barang | `/print/handover/{handover}` | `print.handover` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 48 | Manifest Paket | `/print/manifest/{package}/pdf` | `print.manifest.pdf` | Chrome Print (A4 Landscape) | `HTTP 200` |
| 49 | Export Manifest CSV | `/print/manifest/{package}/csv` | `print.manifest.csv` | CSV | Aktif |
| 50 | Export SISKOPATUH `.xlsm` | `/print/ops/{package}/siskopatuh-xlsm` | `print.ops.siskopatuh.xlsm` | XLSM (Injector) | Aktif |
| 51 | Export SISKOPATUH CSV | `/print/ops/{package}/siskopatuh-csv` | `print.ops.siskopatuh.csv` | CSV | Aktif |
| 52 | Export Manifest Tiket/Visa/Asuransi (`.xlsx`) | `/print/ops/{package}/manifest-xlsx` | `print.ops.manifest.xlsx` | XLSX (Excel Murni) | `HTTP 200` |
| 53 | Export Manifest Maskapai (`.csv`) | `/print/ops/{package}/airline-manifest-csv` | `print.ops.airline-manifest.csv` | CSV | Aktif |
| 54 | Export ID Card & No. Koper | `/print/ops/{package}/idcard-luggage-csv` | `print.ops.idcard.csv` | CSV | Aktif |
| 55 | Export Kekurangan Umroh | `/print/ops/{package}/shortage-csv` | `print.ops.shortage.csv` | CSV | Aktif |
| 56 | Cetak Rooming List Hotel | `/print/ops/{package}/roomlist-pdf` | `print.ops.roomlist.pdf` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 57 | Cetak Block Seat Pesawat | `/print/ops/{package}/blockseat-pdf` | `print.ops.blockseat.pdf` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 58 | Cetak Stiker Koper | `/print/ops/{package}/stickers-pdf` | `print.ops.stickers.pdf` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 59 | Cetak Absensi Manasik / Kegiatan | `/print/ops/{package}/attendance-pdf` | `print.ops.attendance.pdf` | Chrome Print (A4 Portrait, 2 Kolom) | `HTTP 200` |
| 60 | Cetak Label Nama Koper & Cover Paspor | `/print/ops/{package}/name-labels-pdf` | `print.ops.name-labels.pdf` | Chrome Print (A4 Portrait, Grid 3 Kolom) | `HTTP 200` |
| 61 | Cetak Penanda Pintu Kamar Hotel | `/print/ops/{package}/room-doors-pdf` | `print.ops.room-doors.pdf` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 62 | Cetak Daftar Easy Passport | `/print/ops/{package}/easy-passport-pdf` | `print.ops.easy-passport.pdf` | Chrome Print (A4 Landscape) | `HTTP 200` |
| 63 | Cetak Rekomendasi & SPJJ Paspor | `/print/ops/{package}/rekom-passport-pdf` | `print.ops.rekom-passport.pdf` | Chrome Print (A4 Portrait, 3 Hal) | `HTTP 200` |
| 64 | Cetak Surat Kuasa Paspor | `/print/ops/{package}/surat-kuasa-pdf` | `print.ops.surat-kuasa.pdf` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 65 | Cetak Surat Pernyataan Paspor | `/print/ops/{package}/surat-pernyataan-pdf` | `print.ops.surat-pernyataan.pdf` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 66 | Cetak Surat Penambahan Nama (Bin/Binti) | `/print/ops/{package}/surat-penambahan-nama-pdf` | `print.ops.surat-penambahan-nama.pdf` | Chrome Print (A4 Portrait) | `HTTP 200` |
| 67 | Cetak Surat Pernyataan Orang Tua | `/print/ops/{package}/surat-orang-tua-pdf` | `print.ops.surat-orang-tua.pdf` | Chrome Print (A4 Portrait) | `HTTP 200` |

---

## 4. Temuan Audit & Rekomendasi Pemeliharaan

1. **Integritas Navigasi Sangat Baik (`0` broken link aktif):**
   - Seluruh menu sidebar desktop, drawer mobile, tombol aksi, popup Dashboard, dan tab Laporan terhubung ke route valid dan mengembalikan `HTTP 200`.
2. **Halaman Legacy `/master/document-types`:**
   - Saat ini tidak ditautkan di sidebar karena dokumen persyaratan sudah menyatu di **Equipment & Dokumen** (`/master/equipment`). Disarankan tetap dipertahankan sebagai *backward-compatibility* untuk transaksi lama, atau dapat dihapus setelah seluruh data lama dimigrasikan.
3. **File Starter Bawaan Laravel (`resources/views/welcome.blade.php`):**
   - Tidak dipakai oleh aplikasi (root `/` langsung diarahkan ke `/dashboard` atau `/login`), sehingga aman dibiarkan atau dihapus saat pembersihan kode final.

