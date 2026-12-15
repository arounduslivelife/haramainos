# Aturan Wajib Sinkronisasi Folder `.agents` — HaramainOS

Setiap kali ada **penambahan, perubahan, atau penghapusan** fitur, halaman, route, alur kerja, atau endpoint API pada aplikasi **HaramainOS**, pengembang maupun AI agent **WAJIB** memperbarui dokumen terkait di folder `.agents/` dalam sesi pekerjaan yang sama sebelum tugas dinyatakan selesai.

---

## Matriks Dokumen yang Wajib Diperbarui

| Jenis Perubahan pada Aplikasi | File di `.agents/` yang Wajib Diperbarui |
|---|---|
| Penambahan / perubahan / penghapusan **halaman, menu sidebar, atau route web** | `.agents/SITEMAP_DAN_KONEKSI_HALAMAN.md` |
| Penambahan / perubahan **fitur atau perilaku pada halaman** | `.agents/fitur.md` |
| Perubahan **alur penggunaan (SOP)** yang berdampak ke admin/kasir/owner | `.agents/tutorial_haramainos.html` |
| Penambahan / perubahan **endpoint REST API (`/api/v1/*`) atau payload JSON** | `.agents/API_DOCUMENTATION.md` |
| Perubahan **arsitektur besar, tabel database, atau keputusan desain inti** | `.agents/BLUEPRINT_HARAMAINOS.md` |

---

## Checklist Sebelum Menyelesaikan Tugas
1. Pastikan kode & aset frontend (`npm.cmd run build`) sudah diuji dan berjalan tanpa error.
2. Cek apakah perubahan menyentuh salah satu item pada matriks di atas.
3. Perbarui file terkait di `.agents/` (termasuk tanggal pembaruan jika ada) agar dokumentasi selalu 100% sinkron dengan kondisi aktual kode.
4. Pastikan nama produk selalu konsisten menggunakan **HaramainOS** (bukan `HarmainOS`) dan tidak pernah menuliskan kredensial/API key/password ke dalam dokumentasi.

