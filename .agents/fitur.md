# Katalog Fitur Per Halaman — HaramainOS

> **Dokumen:** `.agents/fitur.md`  
> **Referensi:** [SITEMAP_DAN_KONEKSI_HALAMAN.md](./SITEMAP_DAN_KONEKSI_HALAMAN.md)  
> **Pembaruan Terakhir:** 14 Desember 2026

Dokumen ini merinci seluruh fitur yang tersedia pada setiap halaman di aplikasi **HaramainOS** (Sistem Operasional & Keuangan Travel Umroh & Haji).

---

## 1. Akses Publik & Installer

### 1.1 Web Installer (`/install`)
- Uji koneksi database MySQL/MariaDB secara langsung sebelum instalasi.
- Input identitas awal travel (nama travel, URL domain HTTPS, email admin, password admin).
- Otomatis menulis `.env` mode produksi (`APP_ENV=production`, `APP_DEBUG=false`), membuat `storage:link`, membersihkan cache, menjalankan migrasi database, seeding **hanya data default** (COA, Metode Bayar, Jenis Biaya, 18 Item Perlengkapan Default, 7 Dokumen, 3 Kantor Imigrasi Default), serta membuat file kunci `storage/installed`.
- Dilengkapi script `setup-aapanel.sh` dan panduan [PANDUAN_INSTALL_AAPANEL.md](./PANDUAN_INSTALL_AAPANEL.md) khusus VPS aaPanel (Apache + SSL).

### 1.2 Halaman Login (`/login`)
- Menampilkan logo & nama perusahaan dinamis dari Pengaturan (`<x-company-logo />`).
- Autentikasi email & password dengan opsi *Ingat Saya*.
- Proteksi anti-double-submit pada tombol masuk.

### 1.3 Tautan Publik Kwitansi WhatsApp (`/share/payment/{payment}?token=...`)
- Dapat diakses langsung oleh jemaah/konsumen **tanpa perlu login**.
- Diamankan dengan **token HMAC deterministik** (tahan terhadap perbedaan `http`/`https`, IP/tunnel, dan subfolder).
- Menampilkan kwitansi lengkap (nominal, **terbilang**, **jenis pembayaran**, rincian alokasi per jemaah) + tombol **Cetak / Simpan PDF** via dialog cetak Chrome.

---

## 2. Utama — Dashboard (`/dashboard`)

- **Pencarian Cepat Jemaah (Quick Search NIK):**
  - Live search berdasarkan potongan **NIK, Nama, No. KK, No. HP, atau No. Paspor**.
  - Klik hasil membuka **Popup Ringkasan 360° Jemaah** berisi identitas, kontak (tombol chat WA & lihat foto KTP), paspor aktif, status vaksin, saldo tabungan + mutasi terakhir, anggota keluarga se-KK (bisa diklik langsung untuk berpindah profil), daftar paket beserta total tagihan/dibayar/sisa, status dokumen + arsip foto, daftar anomali, serta tombol aksi cepat (*Terima Pembayaran*, *Profil Lengkap*, *Daftarkan ke Paket* khusus yang belum punya paket aktif, atau badge *Jenis & Nama Paket Aktif*).
- **5 Kartu Ringkasan KPI:**
  - Jemaah Terdaftar Aktif & Total Profil Jemaah.
  - **Paket Aktif (Interaktif):** Klik membuka **Galeri Brosur Portrait** → klik brosur membuka **Popup Monitor Paket** berisi daftar jemaah, filter Siap (`✓`) / Perlu Perhatian (`!`), popup detail kekurangan/anomali, dan klik nama untuk menyorot **ikatan keluarga se-KK**.
  - Sisa Tagihan Jemaah & Pembayaran Masuk Bulan Ini.
  - Perlengkapan Belum Lengkap.
  - **Tabungan Jemaah (Interaktif):** Klik membuka **Popup Detail Saldo per Jemaah** beserta tombol Profil, Setor Kwitansi, dan Pilih Paket / badge Paket Aktif.
- **Jadwal Paket Terdekat** (klik langsung membuka Monitor Paket) & **Aktivitas Terbaru**.
- **Toggle Light / Dark Mode** global di header.

---

## 3. Transaksi & Input

### 3.1 Registrasi Jemaah (`/registrations`, `/registrations/create`, `/registrations/{id}`)
- **Daftar Registrasi (`/registrations`):**
  - Filter berdasarkan pencarian (nama/NIK/no. registrasi) dan paket.
  - Blok khusus **Jemaah Belum Pilih Paket (Tabungan Umroh)** dengan tombol **Pilih Paket** untuk langsung mendaftarkan jemaah penabung ke paket.
- **Form Registrasi (`/registrations/create`):**
  - Pilihan mode: **Pilih Paket Sekarang** atau **Belum Pilih Paket (Tabungan)**.
  - **Live Search NIK & Nama** (tidak perlu mengetik 16 digit NIK penuh) + lookup otomatis data jemaah & paspor aktif.
  - **Scan OCR KTP** dengan 2 tombol (**Kamera** & **Galeri**), kompresi gambar otomatis, mendukung **Tesseract.js (offline)** maupun **Gemini AI Vision** (opsional via Pengaturan, batas 100 scan/hari).
  - Data pribadi lengkap (KK, HP, gender, TTL, alamat, pekerjaan, nama ayah/ibu/kakek untuk syarat penambahan nama paspor min. 2 suku kata, riwayat haji/umroh, kesehatan, mahrom, kursi roda).
  - **Kustomisasi Perlengkapan Otomatis** terfilter berdasarkan **Paket & Jenis Kelamin** (`Stok Perusahaan / Kena HPP` vs `Milik Sendiri / Tanpa HPP`).
  - **Komponen Upgradable** (Upgrade Kamar Triple/Double, dll) + Diskon Owner.
  - **Dokumen Persyaratan (Include Paket):** pilihan `Sudah Punya` vs `Diurus Perusahaan`, tombol **Kamera & Galeri/PDF** dengan auto-kompresi & preview thumbnail, peringatan *soft-required* jika dicentang tanpa foto, pengecekan otomatis **Beda Ejaan Nama** (KTP vs Dokumen), dan instruksi dinamis bagi admin.
  - **Pemakaian Saldo Tabungan Otomatis** saat jemaah penabung memilih paket (memotong tagihan & mencatat mutasi tabungan + jurnal).
  - Proteksi **anti-double-submit** di browser & pengecekan duplikat server-side.
- **Detail Registrasi (`/registrations/{id}`):**
  - Ringkasan tagihan, status bayar, status perlengkapan, tombol **Isi / Edit Surat Pernyataan Kesehatan** (8 pertanyaan skrining medis diisi manual oleh user tanpa default otomatis), dan tombol **Cetak Formulir Pendaftaran & Pernyataan Kesehatan (2 Halaman A4 Chrome Print dengan Kop Surat & Footer Pengaturan — siap tanda tangan jemaah)**.
  - **Checklist Kelengkapan Dokumen** dengan tombol **Kamera & Galeri/PDF**, preview arsip tersimpan, cek beda ejaan nama, dan sinkronisasi 2 arah `DOC-VAKSIN` ↔ status vaksin jemaah.
  - Input / tautkan paspor baru (dengan OCR Paspor Kamera/Galeri).
  - Fitur **Ganti Paket** (dengan penyesuaian selisih harga & log riwayat) dan **Ubah Tipe Kamar** (`Quad` / `Triple` / `Double` / `Quint` + opsi biaya upgrade yang otomatis memperbarui tagihan).
  - Riwayat pembayaran & serah terima perlengkapan.

### 3.2 Operasional Paket (`/operations`)
- Pilih paket aktif untuk mengelola operasional keberangkatan dalam **4 Tab Rapi**:
  1. **Room & Seat:** Pengaturan tipe kamar (`Quad`/`Triple`/`Double`/`Quint`), nomor kamar (`Roomlist`), dan blok seat pesawat per keluarga/jemaah.
  2. **ID Card & Koper:** Input ID Card Kemenhaj & No. Koper (merujuk nomor kamar).
  3. **Vaksin & Matriks Dokumen Interaktif:** Update massal status vaksin Meningitis (`belum` / `aktif` / `expired`), dosis, tanggal, dan nomor sertifikat (sinkron 2 arah ke `DOC-VAKSIN`). Kolom checklist vaksin dipisah menjadi **MENINGITIS** (`DOC-VAKSIN`) dan **POLIO** (`DOC-POLIO`) secara independen. Setiap ikon dokumen (`✓` hijau / `⏱` biru / `×` kuning) di matriks dapat **diklik langsung**: jika berkas sudah ada tampil **popup pratinjau dokumen** beserta form pengisian data paspor/vaksin langsung di bawah foto, dan jika belum ada langsung membuka **popup input/upload foto cepat (Kamera & Galeri/PDF)**.
  4. **Easy Passport:** Seleksi batch pengajuan paspor kolektif.
- **Dropdown Tunggal `Cetak & Export` + Modal Cetak Surat:**
  - Export **SISKOPATUH `.xlsm`** (injeksi langsung ke template resmi) & `.csv`.
  - Export **Manifest Tiket / Visa / Asuransi `.xlsx`** (Excel murni, anti berantakan di Excel Indonesia), **Manifest Maskapai CSV**, **ID Card & Koper CSV**, **Kekurangan Umroh CSV**.
  - Cetak Chrome: **Rooming List**, **Block Seat**, **Stiker Koper (dengan info Hotel Makkah/Madinah & kontak TL/Muthawif/PIC)**, **Absensi Manasik / Kegiatan (2 kolom siap paraf)**, **Label Nama Koper & Cover Paspor (grid 3 kolom siap gunting)**, **Penanda Pintu Kamar Hotel**, **Easy Passport**, **Rekomendasi & SPJJ Paspor (3 halaman dengan kop geometris & penomoran otomatis)**, **Surat Kuasa Paspor**, **Surat Pernyataan Paspor**, **Surat Penambahan Nama (Bin/Binti `< 2` suku kata)**, dan **Surat Pernyataan Orang Tua (anak `≤ 17` tahun)**.

### 3.3 Data Jemaah & Paspor (`/pilgrims`, `/pilgrims/create`, `/pilgrims/{id}`, `/pilgrims/{id}/edit`)
- Daftar seluruh profil jemaah dengan pencarian NIK/Nama/KK/HP, status paspor aktif, **total transaksi (registrasi + mutasi tabungan)**, dan badge saldo tabungan.
- **Import Data Historis Alumni & Paket Lama (`.xlsm` SISKOPATUH / `.xlsx`):** Tombol di pojok kanan atas untuk mengunggah langsung file **Template SISKOPATUH (`.xlsm`)** (wajib mengetikkan Nama Paket terlebih dahulu, otomatis membaca 22 kolom A–V termasuk paspor & alamat lengkap) maupun **Download/Upload Template HaramainOS (`.xlsx`)** (status paket `completed`, registrasi `departed`/lunas, anti-duplikat berdasarkan NIK, **tanpa jurnal akuntansi & tanpa potong stok gudang**).
- Form tambah/edit jemaah lengkap + OCR KTP.
- Profil jemaah dengan **Historical Tracking Paspor** (riwayat banyak paspor, tambah paspor baru, tombol aktifkan paspor + auto-tautkan ke registrasi aktif), riwayat seluruh paket, serta riwayat mutasi tabungan.

### 3.4 Serah Terima Barang (`/handovers`, `/handovers/create`, `/handovers/{id}`)
- Pencatatan serah terima perlengkapan **parsial maupun penuh** per jemaah.
- Upload / foto bukti serah terima barang.
- Otomatis mengurangi stok gudang, mencatat mutasi inventori (`out`), dan mengubah status perlengkapan registrasi (`pending` → `partial` → `completed`).
- Cetak **Bukti Serah Terima (Chrome Print)** lengkap dengan foto bukti.

### 3.5 Pembelian (`/purchases`, `/purchases/create`, `/purchases/{id}`)
- Faktur pembelian multi-item barang perlengkapan dari supplier.
- Otomatis menambah stok gudang, menghitung **HPP rata-rata tertimbang (Moving Average)**, mencatat mutasi inventori (`in`), dan membentuk **jurnal akuntansi otomatis**.

### 3.6 Kwitansi (`/payments`, `/payments/create`)
- **Kwitansi Multi-Jemaah:** 1 pembayar (nama diketik manual) bisa menyetor untuk **1 atau banyak jemaah sekaligus** — baik untuk cicilan/DP/pelunasan paket maupun **Setoran Tabungan Umroh**.
- Tampilan jenis pembayaran (`DP`, `Cicilan`, `Pelunasan`, `Setoran Tabungan`, `Multi-Jemaah`).
- Cetak **Kwitansi (Chrome Print)** lengkap dengan **Terbilang**, **Jenis Pembayaran**, dan tabel alokasi jemaah.
- Tombol **Kirim WA** langsung ke WhatsApp jemaah berisi ringkasan kwitansi, terbilang, dan tautan publik kwitansi (`/share/payment/{id}?token=...`).

### 3.7 Input Biaya Paket (`/expenses`)
- Pencatatan kas keluar biaya langsung per paket (Tiket Pesawat, Hotel Makkah/Madinah, Visa, Muthowif, Transportasi Saudi, Handling/Manasik).
- Otomatis membentuk jurnal akuntansi (Debit Beban Paket `51xx`, Kredit Kas/Bank `11xx`).

### 3.8 Input Jurnal Umum (`/journals`, `/journals/create`)
- 4 mode pencatatan akuntansi terpadu:
  1. **Biaya Umum Kantor** (listrik, internet, gaji, promosi, dll).
  2. **Saldo Awal Kas / Modal Awal**.
  3. **Mutasi / Pindah Buku Kas & Bank**.
  4. **Jurnal Manual** (multi-baris Debit = Kredit).

---

## 4. Laporan & Output

### 4.1 Inventori In / Out (`/inventory`)
- Monitoring kartu mutasi stok masuk (pembelian) & keluar (serah terima) seluruh barang gudang.

### 4.2 Laporan — 6 Tab Independen (`/reports`)
Setiap tab memiliki **filter independen** (pindah tab tidak mereset data/filter tab lain), **Cetak Chrome**, dan **Export CSV**:
1. **Kas & Bank:** Filter tanggal & rekening, kartu saldo akhir per rekening, rincian mutasi kas/bank.
2. **Laba Rugi:** Filter periode & paket, ringkasan Laba/Rugi Perusahaan (COA `4xxx` vs `5xxx`), rincian akun, dan tabel Laba/Rugi per Paket.
3. **Piutang & Pembayaran:** Filter periode, paket, & metode bayar; daftar sisa tagihan jemaah (dengan tombol WA pengingat & terima bayar) + rekap kwitansi masuk.
4. **Tabungan Jemaah:** Filter periode & cari jemaah, daftar saldo per jemaah (dengan tombol Pilih Paket / badge Paket Aktif), dan riwayat mutasi tabungan.
5. **Neraca & Buku Besar:** Filter periode & COA, Neraca (Aset vs Kewajiban + Ekuitas & Laba Berjalan), serta Buku Besar/Jurnal.
6. **Operasional & Manifest:** Filter paket & status, rekap kuota, kelengkapan dokumen, paspor bermasalah, vaksin belum aktif, perlengkapan selesai, plus Cetak Manifest & Export CSV.

### 4.3 Log Aktivitas (`/activity-logs`)
- Audit trail lengkap seluruh aksi pengguna (waktu, user, modul, aksi, deskripsi).

---

## 5. Master Data & Sistem

- **Paket Umroh & Haji (`/master/packages`):** CRUD paket, upload brosur portrait, atur perlengkapan bawaan per paket & per gender, aksi tandai berangkat (`departed`).
- **Equipment & Dokumen (`/master/equipment`):** Master 18 perlengkapan default (Pria/Wanita/Semua), 8 dokumen include paket (termasuk **Sertifikat Vaksin Meningitis** `DOC-VAKSIN` dan **Sertifikat Vaksin Polio** `DOC-POLIO` terpisah), komponen upgradable, serta kartu stok per item (`/master/equipment/{id}`).
- **Master Supplier (`/master/suppliers`):** Data vendor/supplier barang.
- **Kas & Jenis Pembayaran (`/master/payment-methods`):** Metode bayar & mapping COA Kas/Bank.
- **Jenis Biaya Paket (`/master/expense-types`):** Kategori biaya paket & mapping COA HPP.
- **Daftar Akun COA (`/master/coa`):** Struktur Chart of Accounts akuntansi.
- **Pusat Import Data (`/import`):** Halaman khusus 4 tab untuk migrasi data cepat tanpa merusak jurnal/stok:
  1. **Import Jemaah & Paket (`.xlsm` SISKOPATUH / `.xlsx` HaramainOS):** ketik Nama Paket + pilih Status (`Aktif` / `Selesai`), otomatis membuat profil jemaah (anti-duplikat NIK), paspor, registrasi, dan 8 baris checklist dokumen (termasuk Vaksin Meningitis & Vaksin Polio terpisah).
  2. **Import Berkas Foto Massal:** pilih Paket + Jenis Dokumen (`KTP`, `KK`, `D3`, `Foto`, `Paspor`, `Vaksin Meningitis`, `Vaksin Polio`) lalu pilih banyak foto sekaligus; nama file otomatis dicocokkan ke nama jemaah/paspor, file sistem diabaikan, `DOC-VAKSIN` menyinkronkan status vaksin Meningitis `aktif`, dan `DOC-POLIO` menambahkan keterangan `Polio` pada dosis vaksin jemaah.
  3. **Import Operasional Paket:** lengkapi otomatis Tanggal Expired Paspor (`DOE`) & hubungan dari `MANIFEST TIKET.xlsx`, Nomor Seat dari `DATA BLOCK SEAT PESAWAT.xlsx`, Nomor/Tipe Kamar (`Quad`/`Triple`/`Double`/`Quint`) dari `ROOMLIST`, serta Riwayat Kesehatan dari `DATA USIA UMROH.xlsx`.
  4. **Import Stok Awal Perlengkapan:** unduh & unggah template `.xlsx` 18 item perlengkapan untuk mengisi stok gudang & HPP rata-rata awal.
- **Pengaturan (`/settings`):** Halaman bertab rapi & responsif mobile: (1) **Profil & Kop Surat** (identitas travel, logo/header/footer surat, warna brand, penandatangan, penerima kuasa, prefix nomor), (2) **Surat & Imigrasi** (format penomoran surat paspor otomatis & master Kantor Imigrasi), (3) **OCR AI & Template** (toggle Gemini AI OCR + API key + kuota 100/hari & template `.xlsm` SISKOPATUH), dan (4) **Reset Data** (kosongkan data transaksi tanpa menghapus data default).
- **Manajemen User (`/users`):** Menu terpisah dengan 3 kartu ringkasan (Total, Aktif, Nonaktif), form tambah user admin baru, serta daftar pengguna dengan live search, filter status, dan tombol aktifkan/nonaktifkan akun.
- **Pembaruan Sistem (`/system-update`):** Menu terpisah khusus **Pembaruan Sistem HaramainOS** (periksa pembaruan, tarik rilis terbaru, penyesuaian struktur database otomatis, ringkasan changelog, dan rincian langkah tanpa menghapus data operasional).

