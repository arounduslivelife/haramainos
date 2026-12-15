# Dokumentasi REST API v1 — HaramainOS (Flutter & External Clients)

> **Base URL (Lokal):** `http://localhost/umrohin/public/api/v1`  
> **Format:** JSON (`Accept: application/json`)  
> **Autentikasi:** Bearer Token (`Authorization: Bearer <token>`) dari `POST /api/v1/auth/login`  
> **Folder Controller:** `app/Http/Controllers/Api/V1/`  
> **File Route:** `routes/api.php`

---

## 1. Format Respons Standar

Semua endpoint mengembalikan struktur JSON seragam:

```json
{
  "success": true,
  "message": "OK",
  "data": { ... },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 42,
    "last_page": 3
  }
}
```
*(Field `meta` hadir khusus pada endpoint berpaginasi.)*

---

## 2. Daftar Endpoint Lengkap (`/api/v1`)

### A. Publik & Autentikasi
| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/app-config` | Publik | Logo perusahaan, nama travel, warna brand, status AI OCR. |
| `POST` | `/auth/login` | Publik | Login (`email`, `password`, `device_name`) → mengembalikan Bearer token (berlaku 30 hari). |
| `GET` | `/auth/me` | Bearer | Profil user yang sedang login & info travel. |
| `POST` | `/auth/logout` | Bearer | Mencabut (revoke) Bearer token aktif. |

### B. OCR KTP & Dashboard 360°
| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `POST` | `/ocr/scan` | Bearer | Upload gambar KTP (`image` multipart) untuk OCR AI Gemini. |
| `GET` | `/dashboard` | Bearer | Statistik KPI, daftar paket aktif, dan 10 aktivitas terbaru. |
| `GET` | `/dashboard/quick-search?q=...` | Bearer | Live search jemaah (NIK, Nama, No. KK, No. HP, No. Paspor). |
| `GET` | `/dashboard/pilgrims/{pilgrim}/summary` | Bearer | Ringkasan 360° jemaah (identitas, keluarga se-KK, paspor, paket, dokumen, tabungan). |
| `GET` | `/dashboard/packages/{package}/monitor` | Bearer | Monitor kesiapan jemaah per paket (`✓`/`!`, anomali, KK). |
| `GET` | `/dashboard/savings` | Bearer | Daftar saldo tabungan per jemaah + status paket aktif. |

### C. Data Jemaah & Paspor
| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/pilgrims` | Bearer | Daftar jemaah berpaginasi (`?search=&per_page=`). |
| `POST` | `/pilgrims` | Bearer | Tambah jemaah baru (mendukung upload `ktp_photo`). |
| `GET` | `/pilgrims/{pilgrim}` | Bearer | Profil lengkap jemaah, riwayat paspor, registrasi, dan tabungan. |
| `PUT` | `/pilgrims/{pilgrim}` | Bearer | Update data jemaah. |
| `GET` | `/pilgrims/lookup-nik?nik=...` | Bearer | Lookup exact NIK untuk auto-fill form. |
| `GET` | `/pilgrims/search?q=...` | Bearer | Autocomplete live search jemaah. |
| `POST` | `/pilgrims/{pilgrim}/passports` | Bearer | Tambah paspor baru + upload foto paspor. |
| `POST` | `/pilgrims/{pilgrim}/passports/{passport}/activate` | Bearer | Aktifkan paspor & auto-tautkan ke registrasi aktif. |

### D. Registrasi Jemaah & Dokumen
| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/registrations` | Bearer | Daftar registrasi (`?package_id=&status=&search=&per_page=`). |
| `GET` | `/registrations/{registration}` | Bearer | Detail registrasi lengkap (dokumen, perlengkapan, pembayaran, serah terima, anomali). |
| `POST` | `/registrations/{registration}/equipment-documents/{registrationEquipment}` | Bearer | Update status dokumen & upload foto/PDF dokumen (`file` multipart), otomatis sinkron `DOC-VAKSIN`. |

### E. Kwitansi & WhatsApp Share
| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/payments` | Bearer | Daftar kwitansi berpaginasi (`?search=&per_page=`). |
| `GET` | `/payments/{payment}` | Bearer | Detail kwitansi termasuk terbilang, jenis pembayaran, & alokasi multi-jemaah. |
| `GET` | `/payments/{payment}/share-link` | Bearer | Menghasilkan URL publik bertoken HMAC & tautan `wa.me` siap kirim. |

### F. Operasional Paket & Serah Terima
| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/operations?package_id=...` | Bearer | Matriks operasional paket (kamar, seat, ID Card Kemenhaj, koper, vaksin, easy passport). |
| `PUT` | `/operations/registrations/{registration}` | Bearer | Update kamar, seat, ID Card, koper, easy passport, dan status vaksin per jemaah. |
| `GET` | `/handovers` | Bearer | Daftar bukti serah terima barang (`?registration_id=`). |
| `GET` | `/handovers/{handover}` | Bearer | Detail bukti serah terima + URL foto bukti. |

### G. Keuangan, Inventori, Laporan 6 Tab & Log
| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/purchases` | Bearer | Daftar faktur pembelian barang. |
| `GET` | `/purchases/{purchase}` | Bearer | Detail faktur pembelian & item. |
| `GET` | `/inventory` | Bearer | Mutasi inventori In/Out (`?equipment_item_id=`). |
| `GET` | `/expenses` | Bearer | Daftar biaya paket (`?package_id=`). |
| `GET` | `/journals` | Bearer | Daftar jurnal akuntansi beserta baris COA. |
| `GET` | `/reports/{tab}` | Bearer | Laporan 6 tab (`cash-bank`, `profit-loss`, `receivables`, `savings`, `balance-ledger`, `operations`) dengan filter query (`start_date`, `end_date`, `package_id`, `coa_id`, `payment_method_id`, `search`). |
| `GET` | `/activity-logs` | Bearer | Audit log aktivitas pengguna. |

### H. Master Data
| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/master/packages` | Bearer | Daftar paket Umroh & Haji (`?status=open`). |
| `GET` | `/master/packages/{package}` | Bearer | Detail paket beserta perlengkapan bawaannya. |
| `GET` | `/master/equipment` | Bearer | Daftar equipment (`?item_type=stocked|document|non_stocked&gender=L|P`). |
| `GET` | `/master/equipment/{equipment}` | Bearer | Detail item & 30 mutasi stok terakhir. |
| `GET` | `/master/suppliers` | Bearer | Daftar supplier. |
| `GET` | `/master/payment-methods` | Bearer | Daftar metode pembayaran & akun COA. |
| `GET` | `/master/expense-types` | Bearer | Daftar kategori biaya paket. |
| `GET` | `/master/coa` | Bearer | Daftar Chart of Accounts. |
| `GET` | `/master/immigration-offices` | Bearer | Daftar master Kantor Imigrasi. |

---

## 3. Contoh Integrasi Cepat di Flutter (`dio`)

```dart
final dio = Dio(BaseOptions(
  baseUrl: 'https://domain-anda.com/api/v1',
  headers: {'Accept': 'application/json'},
));

// 1. Login
final loginRes = await dio.post('/auth/login', data: {
  'email': 'admin@haramainos.local',
  'password': 'password',
  'device_name': 'Flutter Android',
});
final token = loginRes.data['data']['token'];
dio.options.headers['Authorization'] = 'Bearer $token';

// 2. Ambil Dashboard
final dashRes = await dio.get('/dashboard');

// 3. Upload Foto Dokumen Jemaah
final formData = FormData.fromMap({
  'is_submitted': 1,
  'ownership': 'self',
  'file': await MultipartFile.fromFile(filePath, filename: 'ktp.jpg'),
});
await dio.post('/registrations/$regId/equipment-documents/$docId', data: formData);
```

