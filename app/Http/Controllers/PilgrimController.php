<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\Package;
use App\Models\Pilgrim;
use App\Models\PilgrimPassport;
use App\Models\Registration;
use App\Models\RegistrationEquipment;
use App\Services\ActivityLogger;
use App\Services\SimpleXlsxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PilgrimController extends Controller
{
    public function index(Request $request): View
    {
        $query = Pilgrim::with(['activePassport'])
            ->withCount(['registrations', 'savingLedgers'])
            ->latest();

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('full_name', 'like', "%{$s}%")
                    ->orWhere('nik', 'like', "%{$s}%")
                    ->orWhere('no_kk', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $pilgrims = $query->paginate(15)->withQueryString();

        return view('pilgrims.index', compact('pilgrims'));
    }

    public function create(): View
    {
        return view('pilgrims.form', [
            'pilgrim' => new Pilgrim(['gender' => 'L']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20', 'unique:pilgrims,nik'],
            'no_kk' => ['nullable', 'string', 'max:20'],
            'full_name' => ['required', 'string', 'max:180'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'home_phone' => ['nullable', 'string', 'max:40'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'education' => ['nullable', 'string', 'max:30'],
            'nationality' => ['nullable', 'string', 'max:10'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'grandfather_name' => ['nullable', 'string', 'max:150'],
            'haji_history' => ['nullable', 'in:belum,1_kali,2_kali,lebih_3_kali'],
            'umroh_history' => ['nullable', 'in:belum,1_kali,2_kali,lebih_3_kali'],
            'medical_history' => ['nullable', 'string'],
            'vaccine_status' => ['nullable', 'in:belum,aktif,expired'],
            'vaccine_doses' => ['nullable', 'string', 'max:80'],
            'vaccine_date' => ['nullable', 'date'],
            'vaccine_expiry_date' => ['nullable', 'date'],
            'vaccine_certificate_no' => ['nullable', 'string', 'max:80'],
            'ktp_photo' => ['nullable', 'image', 'max:5120'],
            'notes' => ['nullable', 'string'],
            // Opsional paspor awal
            'passport_number' => ['nullable', 'string', 'max:40'],
            'passport_name' => ['nullable', 'string', 'max:150'],
            'issuing_office' => ['nullable', 'string', 'max:120'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        $pilgrim = DB::transaction(function () use ($validated, $request) {
            $ktpPath = $request->hasFile('ktp_photo')
                ? $request->file('ktp_photo')->store('ktp', 'public')
                : null;

            $pilgrim = Pilgrim::create([
                'nik' => preg_replace('/\D/', '', $validated['nik']) ?: $validated['nik'],
                'no_kk' => ! empty($validated['no_kk']) ? (preg_replace('/\D/', '', $validated['no_kk']) ?: $validated['no_kk']) : null,
                'full_name' => $validated['full_name'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'] ?? null,
                'birth_date' => $validated['birth_date'] ?? null,
                'address' => $validated['address'] ?? null,
                'province' => $validated['province'] ?? null,
                'city' => $validated['city'] ?? null,
                'district' => $validated['district'] ?? null,
                'village' => $validated['village'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'home_phone' => $validated['home_phone'] ?? null,
                'occupation' => $validated['occupation'] ?? null,
                'marital_status' => $validated['marital_status'] ?? null,
                'education' => $validated['education'] ?? null,
                'nationality' => $validated['nationality'] ?? 'WNI',
                'father_name' => $validated['father_name'] ?? null,
                'mother_name' => $validated['mother_name'] ?? null,
                'grandfather_name' => $validated['grandfather_name'] ?? null,
                'haji_history' => $validated['haji_history'] ?? 'belum',
                'umroh_history' => $validated['umroh_history'] ?? 'belum',
                'medical_history' => $validated['medical_history'] ?? null,
                'vaccine_status' => $validated['vaccine_status'] ?? 'belum',
                'vaccine_doses' => $validated['vaccine_doses'] ?? null,
                'vaccine_date' => $validated['vaccine_date'] ?? null,
                'vaccine_expiry_date' => $validated['vaccine_expiry_date'] ?? null,
                'vaccine_certificate_no' => $validated['vaccine_certificate_no'] ?? null,
                'ktp_photo_path' => $ktpPath,
                'notes' => $validated['notes'] ?? null,
            ]);

            if (! empty($validated['passport_number'])) {
                $pilgrim->passports()->create([
                    'passport_number' => strtoupper(trim($validated['passport_number'])),
                    'passport_name' => ! empty($validated['passport_name']) ? strtoupper(trim($validated['passport_name'])) : null,
                    'issuing_office' => $validated['issuing_office'] ?? null,
                    'issue_date' => $validated['issue_date'] ?? null,
                    'expiry_date' => $validated['expiry_date'] ?? null,
                    'is_active' => true,
                ]);
            }

            ActivityLogger::log(
                action: 'create',
                module: 'pilgrims',
                description: "Menambah data jemaah baru: {$pilgrim->full_name} (NIK: {$pilgrim->nik}).",
                subject: $pilgrim,
                newValues: $pilgrim->toArray()
            );

            return $pilgrim;
        });

        return redirect()->route('pilgrims.show', $pilgrim)
            ->with('success', "Data jemaah {$pilgrim->full_name} berhasil disimpan.");
    }

    public function show(Pilgrim $pilgrim): View
    {
        $pilgrim->load([
            'passports',
            'registrations.package',
            'registrations.passport',
            'savingLedgers.payment',
        ]);

        $familyMembers = $pilgrim->no_kk
            ? Pilgrim::where('no_kk', $pilgrim->no_kk)->where('id', '!=', $pilgrim->id)->get()
            : collect();

        return view('pilgrims.show', compact('pilgrim', 'familyMembers'));
    }

    public function edit(Pilgrim $pilgrim): View
    {
        return view('pilgrims.form', compact('pilgrim'));
    }

    public function update(Request $request, Pilgrim $pilgrim): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20', 'unique:pilgrims,nik,' . $pilgrim->id],
            'no_kk' => ['nullable', 'string', 'max:20'],
            'full_name' => ['required', 'string', 'max:180'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'home_phone' => ['nullable', 'string', 'max:40'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'education' => ['nullable', 'string', 'max:30'],
            'nationality' => ['nullable', 'string', 'max:10'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'grandfather_name' => ['nullable', 'string', 'max:150'],
            'haji_history' => ['nullable', 'in:belum,1_kali,2_kali,lebih_3_kali'],
            'umroh_history' => ['nullable', 'in:belum,1_kali,2_kali,lebih_3_kali'],
            'medical_history' => ['nullable', 'string'],
            'vaccine_status' => ['nullable', 'in:belum,aktif,expired'],
            'vaccine_doses' => ['nullable', 'string', 'max:80'],
            'vaccine_date' => ['nullable', 'date'],
            'vaccine_expiry_date' => ['nullable', 'date'],
            'vaccine_certificate_no' => ['nullable', 'string', 'max:80'],
            'ktp_photo' => ['nullable', 'image', 'max:5120'],
            'notes' => ['nullable', 'string'],
        ]);

        $old = $pilgrim->toArray();

        $ktpPath = $pilgrim->ktp_photo_path;
        if ($request->hasFile('ktp_photo')) {
            if ($ktpPath) {
                Storage::disk('public')->delete($ktpPath);
            }
            $ktpPath = $request->file('ktp_photo')->store('ktp', 'public');
        }

        $pilgrim->update([
            'nik' => preg_replace('/\D/', '', $validated['nik']) ?: $validated['nik'],
            'no_kk' => ! empty($validated['no_kk']) ? (preg_replace('/\D/', '', $validated['no_kk']) ?: $validated['no_kk']) : null,
            'full_name' => $validated['full_name'],
            'gender' => $validated['gender'],
            'birth_place' => $validated['birth_place'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'address' => $validated['address'] ?? null,
            'province' => $validated['province'] ?? null,
            'city' => $validated['city'] ?? null,
            'district' => $validated['district'] ?? null,
            'village' => $validated['village'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'home_phone' => $validated['home_phone'] ?? null,
            'occupation' => $validated['occupation'] ?? null,
            'marital_status' => $validated['marital_status'] ?? null,
            'education' => $validated['education'] ?? null,
            'nationality' => $validated['nationality'] ?? 'WNI',
            'father_name' => $validated['father_name'] ?? null,
            'mother_name' => $validated['mother_name'] ?? null,
            'grandfather_name' => $validated['grandfather_name'] ?? null,
            'haji_history' => $validated['haji_history'] ?? 'belum',
            'umroh_history' => $validated['umroh_history'] ?? 'belum',
            'medical_history' => $validated['medical_history'] ?? null,
            'vaccine_status' => $validated['vaccine_status'] ?? 'belum',
            'vaccine_doses' => $validated['vaccine_doses'] ?? null,
            'vaccine_date' => $validated['vaccine_date'] ?? null,
            'vaccine_expiry_date' => $validated['vaccine_expiry_date'] ?? null,
            'vaccine_certificate_no' => $validated['vaccine_certificate_no'] ?? null,
            'ktp_photo_path' => $ktpPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        ActivityLogger::log(
            action: 'update',
            module: 'pilgrims',
            description: "Memperbarui data jemaah: {$pilgrim->full_name} (NIK: {$pilgrim->nik}).",
            subject: $pilgrim,
            oldValues: $old,
            newValues: $pilgrim->toArray()
        );

        return redirect()->route('pilgrims.show', $pilgrim)
            ->with('success', "Data jemaah {$pilgrim->full_name} berhasil diperbarui.");
    }

    public function storePassport(Request $request, Pilgrim $pilgrim): RedirectResponse
    {
        $validated = $request->validate([
            'passport_number' => ['required', 'string', 'max:40'],
            'passport_name' => ['nullable', 'string', 'max:150'],
            'issuing_office' => ['nullable', 'string', 'max:120'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $setActive = $request->boolean('is_active', true);

        DB::transaction(function () use ($pilgrim, $validated, $request, $setActive) {
            if ($setActive) {
                $pilgrim->passports()->update(['is_active' => false]);
            }

            $photoPath = $request->hasFile('photo')
                ? $request->file('photo')->store('passports', 'public')
                : null;

            $passport = $pilgrim->passports()->create([
                'passport_number' => strtoupper(trim($validated['passport_number'])),
                'passport_name' => ! empty($validated['passport_name']) ? strtoupper(trim($validated['passport_name'])) : null,
                'issuing_office' => $validated['issuing_office'] ?? null,
                'issue_date' => $validated['issue_date'] ?? null,
                'expiry_date' => $validated['expiry_date'] ?? null,
                'is_active' => $setActive,
                'photo_path' => $photoPath,
            ]);

            // Auto-tautkan ke transaksi aktif jemaah ini yang belum memiliki paspor
            if ($setActive) {
                $pilgrim->registrations()
                    ->where('status', 'active')
                    ->whereNull('pilgrim_passport_id')
                    ->update(['pilgrim_passport_id' => $passport->id]);
            }

            ActivityLogger::log(
                action: 'create',
                module: 'passports',
                description: "Menambah paspor {$passport->passport_number} untuk jemaah {$pilgrim->full_name}" . ($setActive ? ' (diset aktif).' : '.'),
                subject: $passport,
                newValues: $passport->toArray()
            );
        });

        return redirect()->route('pilgrims.show', $pilgrim)
            ->with('success', 'Data paspor baru berhasil ditambahkan. Riwayat transaksi lama tetap terikat pada paspor sebelumnya.');
    }

    public function activatePassport(Pilgrim $pilgrim, PilgrimPassport $passport): RedirectResponse
    {
        abort_unless($passport->pilgrim_id === $pilgrim->id, 404);

        DB::transaction(function () use ($pilgrim, $passport) {
            $pilgrim->passports()->update(['is_active' => false]);
            $passport->update(['is_active' => true]);

            // Auto-tautkan ke transaksi aktif yang paspornya masih kosong
            $pilgrim->registrations()
                ->where('status', 'active')
                ->whereNull('pilgrim_passport_id')
                ->update(['pilgrim_passport_id' => $passport->id]);

            ActivityLogger::log(
                action: 'update',
                module: 'passports',
                description: "Mengaktifkan paspor {$passport->passport_number} sebagai paspor aktif jemaah {$pilgrim->full_name}.",
                subject: $passport
            );
        });

        return redirect()->route('pilgrims.show', $pilgrim)
            ->with('success', "Paspor {$passport->passport_number} sekarang menjadi paspor aktif.");
    }

    public function lookupByNik(Request $request): JsonResponse
    {
        $nik = preg_replace('/\D/', '', (string) $request->query('nik', ''));

        if (strlen($nik) < 6) {
            return response()->json(['found' => false]);
        }

        $pilgrim = Pilgrim::with('activePassport')->where('nik', $nik)->first();

        if (! $pilgrim) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'pilgrim' => $this->serializePilgrimForLookup($pilgrim),
        ]);
    }

    /**
     * Live search jemaah berdasarkan potongan NIK, Nama, atau No. HP.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $digits = preg_replace('/\D/', '', $q);

        $pilgrims = Pilgrim::with('activePassport')
            ->where(function ($query) use ($q, $digits) {
                $query->where('full_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
                if ($digits !== '') {
                    $query->orWhere('nik', 'like', "%{$digits}%");
                }
            })
            ->orderBy('full_name')
            ->limit(10)
            ->get()
            ->map(fn (Pilgrim $p) => $this->serializePilgrimForLookup($p))
            ->values();

        return response()->json(['results' => $pilgrims]);
    }

    /**
     * Format data jemaah konsisten untuk autocomplete & lookup NIK.
     */
    protected function serializePilgrimForLookup(Pilgrim $pilgrim): array
    {
        return [
            'id' => $pilgrim->id,
            'nik' => $pilgrim->nik,
            'no_kk' => $pilgrim->no_kk,
            'full_name' => $pilgrim->full_name,
            'gender' => $pilgrim->gender,
            'birth_place' => $pilgrim->birth_place,
            'birth_date' => $pilgrim->birth_date?->format('Y-m-d'),
            'address' => $pilgrim->address,
            'phone' => $pilgrim->phone,
            'occupation' => $pilgrim->occupation,
            'father_name' => $pilgrim->father_name,
            'mother_name' => $pilgrim->mother_name,
            'grandfather_name' => $pilgrim->grandfather_name,
            'haji_history' => $pilgrim->haji_history ?? 'belum',
            'umroh_history' => $pilgrim->umroh_history ?? 'belum',
            'medical_history' => $pilgrim->medical_history,
            'savings_balance' => (float) $pilgrim->savings_balance,
            'active_passport' => $pilgrim->activePassport ? [
                'id' => $pilgrim->activePassport->id,
                'passport_number' => $pilgrim->activePassport->passport_number,
                'passport_name' => $pilgrim->activePassport->passport_name,
                'expiry_date' => $pilgrim->activePassport->expiry_date?->format('d M Y'),
                'expiry_date_iso' => $pilgrim->activePassport->expiry_date?->format('Y-m-d'),
            ] : null,
        ];
    }

    /**
     * Download Template Excel (.xlsx) untuk Import Data Jemaah Lama & Paket Historis (Sudah Lewat).
     */
    public function downloadHistoricalTemplate(SimpleXlsxService $xlsx): Response
    {
        $headers = [
            'nik',
            'nama_lengkap',
            'jenis_kelamin',
            'no_kk',
            'tempat_lahir',
            'tanggal_lahir',
            'no_hp',
            'alamat',
            'nama_ayah',
            'nama_ibu',
            'no_paspor',
            'tgl_expired_paspor',
            'kode_paket',
            'nama_paket',
            'jenis_paket',
            'tanggal_berangkat',
            'harga_paket',
            'tipe_kamar',
        ];

        $sampleRows = [
            [
                '3201010101850001',
                'AHMAD FAUZI',
                'L',
                '3201010101850099',
                'BANDUNG',
                '1985-05-12',
                '081234567890',
                'JL. MERDEKA NO. 10 BANDUNG',
                'HASAN',
                'SITI AMINAH',
                'C1234567',
                '2029-05-12',
                'UMR-2024-01',
                'Umroh Syawal 2024 (12 Hari)',
                'umroh',
                '2024-04-20',
                '32000000',
                'quad',
            ],
            [
                '3201010202880002',
                'FATIMAH ZAHRA',
                'P',
                '3201010101850099',
                'BANDUNG',
                '1988-08-17',
                '081234567891',
                'JL. MERDEKA NO. 10 BANDUNG',
                'ABDULLAH',
                'KHADIJAH',
                'C7654321',
                '2029-08-17',
                'UMR-2024-01',
                'Umroh Syawal 2024 (12 Hari)',
                'umroh',
                '2024-04-20',
                '32000000',
                'double',
            ],
        ];

        $binary = $xlsx->buildXlsx($headers, $sampleRows, 'Data Historis Jemaah');

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template-Import-Historis-HaramainOS.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Import massal Data Jemaah Lama & Paket Historis (.xlsm SISKOPATUH / .xlsx) — TANPA jurnal akuntansi & TANPA potong stok gudang.
     */
    public function importHistoricalXlsx(Request $request, SimpleXlsxService $xlsx): RedirectResponse
    {
        $validated = $request->validate([
            'import_mode' => ['nullable', 'in:siskopatuh,template'],
            'package_name' => ['nullable', 'string', 'max:180'],
            'package_code' => ['nullable', 'string', 'max:40'],
            'package_type' => ['nullable', 'in:umroh,haji'],
            'package_status' => ['nullable', 'in:completed,open'],
            'departure_date' => ['nullable', 'date'],
            'package_price' => ['nullable', 'string', 'max:30'],
            'file' => ['required', 'file', 'max:10240', function ($attr, $value, $fail) {
                $ext = strtolower($value->getClientOriginalExtension());
                if (! in_array($ext, ['xlsx', 'xlsm'], true)) {
                    $fail('File harus berformat Excel (.xlsm atau .xlsx).');
                }
            }],
        ]);

        try {
            $rows = $xlsx->parseXlsx($request->file('file')->getRealPath());
        } catch (\Throwable $e) {
            return redirect()->route('pilgrims.index')
                ->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        if (empty($rows)) {
            return redirect()->route('pilgrims.index')
                ->with('error', 'File Excel kosong atau tidak memiliki baris data di bawah header.');
        }

        // Deteksi otomatis apakah file menggunakan format Template SISKOPATUH (.xlsm)
        $firstRow = $rows[0];
        $isSiskopatuh = array_key_exists('no_identitas', $firstRow)
            || array_key_exists('nama_sesuai_dengan_nama_pada_kartu_vaksin', $firstRow)
            || array_key_exists('title', $firstRow);

        $formPkgName = trim((string) ($validated['package_name'] ?? ''));
        if ($isSiskopatuh && $formPkgName === '') {
            return redirect()->route('pilgrims.index')
                ->with('error', 'Nama Paket wajib diisi sebelum mengunggah file Template SISKOPATUH (.xlsm).');
        }

        $formPkgCode = strtoupper(trim((string) ($validated['package_code'] ?? '')));
        $formPkgType = ($validated['package_type'] ?? 'umroh') === 'haji' ? 'haji' : 'umroh';
        $formPkgStatus = ($validated['package_status'] ?? 'completed') === 'open' ? 'open' : 'completed';
        $formDepDate = ! empty($validated['departure_date']) ? $validated['departure_date'] : now()->subMonth()->format('Y-m-d');
        $formPrice = (float) preg_replace('/\D/', '', (string) ($validated['package_price'] ?? '0'));

        // Jika mode SISKOPATUH & kode paket kosong, buat kode otomatis unik atau pakai paket bernama sama
        $defaultPkgCode = $formPkgCode;
        if ($isSiskopatuh && $defaultPkgCode === '') {
            $existingByName = Package::where('name', $formPkgName)->first();
            $defaultPkgCode = $existingByName
                ? $existingByName->code
                : ('HIST-' . date('Ym', strtotime($formDepDate)) . '-' . strtoupper(substr(md5($formPkgName . $formDepDate), 0, 4)));
        }

        $stats = [
            'pilgrims_created' => 0,
            'pilgrims_reused' => 0,
            'packages_created' => 0,
            'registrations_created' => 0,
            'skipped' => 0,
        ];

        DB::transaction(function () use ($rows, $xlsx, $isSiskopatuh, $formPkgName, $defaultPkgCode, $formPkgType, $formPkgStatus, $formDepDate, $formPrice, &$stats) {
            $regSeq = (int) Registration::max('id');
            $docItems = EquipmentItem::where('item_type', 'document')->where('is_active', true)->get(['id', 'code']);

            foreach ($rows as $row) {
                if ($isSiskopatuh) {
                    $rawNik = preg_replace('/\D/', '', (string) ($row['no_identitas'] ?? ''));
                    $fullName = trim((string) ($row['nama_sesuai_dengan_nama_pada_kartu_vaksin'] ?? $row['nama'] ?? ''));
                    $pkgCode = $defaultPkgCode;
                    $pkgName = $formPkgName;

                    $titleRaw = strtoupper(trim((string) ($row['title'] ?? 'TUAN')));
                    $gender = (str_contains($titleRaw, 'NYONYA') || str_contains($titleRaw, 'NONA') || str_contains($titleRaw, 'MRS') || str_contains($titleRaw, 'MISS') || $titleRaw === 'P')
                        ? 'P'
                        : 'L';

                    $rawKk = '';
                    $birthPlace = trim((string) ($row['tempat_lahir'] ?? '')) ?: null;
                    $birthDate = $xlsx->parseExcelDate($row['tanggal_lahir_yyyy_mm_dd'] ?? $row['tanggal_lahir'] ?? null);
                    $address = trim((string) ($row['alamat'] ?? '')) ?: null;
                    $province = trim((string) ($row['provinsi'] ?? '')) ?: null;
                    $city = trim((string) ($row['kabupaten'] ?? '')) ?: null;
                    $district = trim((string) ($row['kecamatan'] ?? '')) ?: null;
                    $village = trim((string) ($row['kelurahan'] ?? '')) ?: null;
                    $homePhone = trim((string) ($row['no_telepon'] ?? '')) ?: null;
                    $phone = trim((string) ($row['no_hp'] ?? '')) ?: null;
                    $nationality = strtoupper(trim((string) ($row['kewarganegaraan'] ?? 'WNI'))) ?: 'WNI';
                    $maritalStatus = strtoupper(trim((string) ($row['status_pernikahan'] ?? ''))) ?: null;
                    $education = strtoupper(trim((string) ($row['pendidikan'] ?? ''))) ?: null;
                    $occupation = strtoupper(trim((string) ($row['pekerjaan'] ?? ''))) ?: null;
                    $fatherName = trim((string) ($row['nama_ayah'] ?? '')) ?: null;
                    $motherName = null;

                    $ppNo = strtoupper(trim((string) ($row['no_paspor'] ?? '')));
                    $ppName = trim((string) ($row['nama_paspor'] ?? '')) ?: null;
                    $ppIssueDate = $xlsx->parseExcelDate($row['tanggal_dikeluarkan_paspor_yyyy_mm_dd'] ?? $row['tanggal_dikeluarkan_paspor'] ?? null);
                    $ppExpiryDate = $xlsx->parseExcelDate($row['tgl_expired_paspor'] ?? null);
                    $ppCity = trim((string) ($row['kota_paspor'] ?? '')) ?: null;

                    $depDate = $formDepDate;
                    $price = $formPrice;
                    $pkgType = $formPkgType;
                    $roomType = 'quad';
                } else {
                    $rawNik = preg_replace('/\D/', '', (string) ($row['nik'] ?? ''));
                    $fullName = trim((string) ($row['nama_lengkap'] ?? ''));
                    $pkgCode = strtoupper(trim((string) ($row['kode_paket'] ?? ''))) ?: $defaultPkgCode;
                    $pkgName = trim((string) ($row['nama_paket'] ?? '')) ?: $formPkgName;

                    $genderRaw = strtoupper(trim((string) ($row['jenis_kelamin'] ?? 'L')));
                    $gender = str_starts_with($genderRaw, 'P') || str_starts_with($genderRaw, 'W') ? 'P' : 'L';
                    $rawKk = preg_replace('/\D/', '', (string) ($row['no_kk'] ?? ''));

                    $birthPlace = trim((string) ($row['tempat_lahir'] ?? '')) ?: null;
                    $birthDate = $xlsx->parseExcelDate($row['tanggal_lahir'] ?? null);
                    $address = trim((string) ($row['alamat'] ?? '')) ?: null;
                    $province = trim((string) ($row['provinsi'] ?? '')) ?: null;
                    $city = trim((string) ($row['kabupaten'] ?? '')) ?: null;
                    $district = trim((string) ($row['kecamatan'] ?? '')) ?: null;
                    $village = trim((string) ($row['kelurahan'] ?? '')) ?: null;
                    $homePhone = trim((string) ($row['no_telepon'] ?? '')) ?: null;
                    $phone = trim((string) ($row['no_hp'] ?? '')) ?: null;
                    $nationality = 'WNI';
                    $maritalStatus = null;
                    $education = null;
                    $occupation = null;
                    $fatherName = trim((string) ($row['nama_ayah'] ?? '')) ?: null;
                    $motherName = trim((string) ($row['nama_ibu'] ?? '')) ?: null;

                    $ppNo = strtoupper(trim((string) ($row['no_paspor'] ?? '')));
                    $ppName = null;
                    $ppIssueDate = null;
                    $ppExpiryDate = $xlsx->parseExcelDate($row['tgl_expired_paspor'] ?? null);
                    $ppCity = null;

                    $depDate = $xlsx->parseExcelDate($row['tanggal_berangkat'] ?? null) ?? $formDepDate;
                    $price = (float) preg_replace('/\D/', '', (string) ($row['harga_paket'] ?? '0'));
                    $pkgTypeRaw = strtolower(trim((string) ($row['jenis_paket'] ?? $formPkgType)));
                    $pkgType = str_contains($pkgTypeRaw, 'haji') ? 'haji' : 'umroh';
                    $roomRaw = strtolower(trim((string) ($row['tipe_kamar'] ?? 'quad')));
                    $roomType = in_array($roomRaw, ['quad', 'triple', 'double'], true) ? $roomRaw : 'quad';
                }

                if ($rawNik === '' || $fullName === '' || $pkgCode === '' || $pkgName === '') {
                    $stats['skipped']++;
                    continue;
                }

                // 1. Cari atau buat Jemaah (anti-duplikat berdasarkan NIK)
                $pilgrim = Pilgrim::where('nik', $rawNik)->first();
                if ($pilgrim) {
                    $stats['pilgrims_reused']++;
                    $pilgrim->update([
                        'no_kk' => $pilgrim->no_kk ?: ($rawKk !== '' ? $rawKk : null),
                        'birth_place' => $pilgrim->birth_place ?: $birthPlace,
                        'birth_date' => $pilgrim->birth_date ?: $birthDate,
                        'phone' => $pilgrim->phone ?: $phone,
                        'home_phone' => $pilgrim->home_phone ?: $homePhone,
                        'address' => $pilgrim->address ?: $address,
                        'province' => $pilgrim->province ?: $province,
                        'city' => $pilgrim->city ?: $city,
                        'district' => $pilgrim->district ?: $district,
                        'village' => $pilgrim->village ?: $village,
                        'father_name' => $pilgrim->father_name ?: $fatherName,
                        'mother_name' => $pilgrim->mother_name ?: $motherName,
                        'marital_status' => $pilgrim->marital_status ?: $maritalStatus,
                        'education' => $pilgrim->education ?: $education,
                        'occupation' => $pilgrim->occupation ?: $occupation,
                    ]);
                } else {
                    $pilgrim = Pilgrim::create([
                        'nik' => $rawNik,
                        'no_kk' => $rawKk !== '' ? $rawKk : null,
                        'full_name' => $fullName,
                        'gender' => $gender,
                        'birth_place' => $birthPlace,
                        'birth_date' => $birthDate,
                        'phone' => $phone,
                        'home_phone' => $homePhone,
                        'address' => $address,
                        'province' => $province,
                        'city' => $city,
                        'district' => $district,
                        'village' => $village,
                        'nationality' => $nationality,
                        'marital_status' => $maritalStatus,
                        'education' => $education,
                        'occupation' => $occupation,
                        'father_name' => $fatherName,
                        'mother_name' => $motherName,
                        'umroh_history' => '1_kali',
                    ]);
                    $stats['pilgrims_created']++;
                }

                // 2. Paspor historis (opsional)
                $passport = null;
                if ($ppNo !== '' && $ppNo !== '-') {
                    $passport = $pilgrim->passports()->where('passport_number', $ppNo)->first();
                    if (! $passport) {
                        $hasActive = $pilgrim->passports()->where('is_active', true)->exists();
                        $passport = $pilgrim->passports()->create([
                            'passport_number' => $ppNo,
                            'passport_name' => $ppName,
                            'issuing_office' => $ppCity,
                            'issue_date' => $ppIssueDate,
                            'expiry_date' => $ppExpiryDate,
                            'is_active' => ! $hasActive,
                        ]);
                    }
                }

                // 3. Paket historis (status = completed)
                $package = Package::where('code', $pkgCode)->first();
                if (! $package) {
                    $package = Package::create([
                        'code' => $pkgCode,
                        'name' => $pkgName,
                        'type' => $pkgType,
                        'departure_date' => $depDate,
                        'quota' => max(45, count($rows)),
                        'base_price' => $price,
                        'default_room_type' => 'quad',
                        'status' => $formPkgStatus,
                        'description' => $isSiskopatuh
                            ? 'Paket historis (hasil import Template SISKOPATUH .xlsm).'
                            : 'Paket historis (hasil import arsip alumni).',
                    ]);
                    $stats['packages_created']++;
                }

                // 4. Riwayat registrasi historis (status = departed, lunas, perlengkapan selesai, TANPA jurnal/stok)
                $alreadyInPkg = Registration::where('pilgrim_id', $pilgrim->id)
                    ->where('package_id', $package->id)
                    ->exists();

                if ($alreadyInPkg) {
                    $stats['skipped']++;
                    continue;
                }

                $regSeq++;

                $reg = Registration::create([
                    'registration_no' => 'HIST-' . date('Ym') . '-' . str_pad((string) $regSeq, 4, '0', STR_PAD_LEFT),
                    'pilgrim_id' => $pilgrim->id,
                    'package_id' => $package->id,
                    'pilgrim_passport_id' => $passport?->id,
                    'room_type' => $roomType,
                    'base_price' => $price,
                    'addon_total' => 0,
                    'discount_amount' => 0,
                    'total_price' => $price,
                    'total_paid' => $price,
                    'remaining_balance' => 0,
                    'payment_status' => 'paid',
                    'equipment_status' => 'completed',
                    'status' => $formPkgStatus === 'open' ? 'active' : 'departed',
                    'notes' => $isSiskopatuh
                        ? 'Arsip historis (import Template SISKOPATUH .xlsm — tanpa jurnal & tanpa potong stok).'
                        : 'Arsip historis (import .xlsx — tanpa jurnal & tanpa potong stok).',
                    'registered_by' => Auth::id(),
                ]);

                // Siapkan 7 baris checklist dokumen agar import foto massal & checklist berjalan mulus
                foreach ($docItems as $docItem) {
                    $isPasporReady = $docItem->code === 'DOC-PASPOR' && $passport !== null;
                    RegistrationEquipment::create([
                        'registration_id' => $reg->id,
                        'equipment_item_id' => $docItem->id,
                        'ownership' => $docItem->code === 'DOC-VISA' ? 'company' : 'self',
                        'qty_required' => 1,
                        'qty_handed_over' => 0,
                        'unit_hpp' => 0,
                        'selling_price' => 0,
                        'is_submitted' => $isPasporReady,
                    ]);
                }

                $stats['registrations_created']++;
            }

            ActivityLogger::log(
                action: 'import',
                module: 'pilgrims',
                description: "Import data historis (" . ($isSiskopatuh ? 'SISKOPATUH .xlsm' : 'Template .xlsx') . "): {$stats['pilgrims_created']} jemaah baru, {$stats['packages_created']} paket selesai, {$stats['registrations_created']} riwayat keberangkatan ({$stats['skipped']} baris dilewati)."
            );
        });

        $targetRoute = $request->input('redirect_to') === 'import' ? 'import.index' : 'pilgrims.index';

        return redirect()->route($targetRoute)->with(
            'success',
            "Import selesai! {$stats['pilgrims_created']} jemaah baru ({$stats['pilgrims_reused']} sudah terdaftar), {$stats['packages_created']} paket dibuat, {$stats['registrations_created']} registrasi + checklist dokumen ditambahkan"
            . ($stats['skipped'] > 0 ? " ({$stats['skipped']} baris dilewati karena kosong/duplikat)." : '.')
        );
    }
}

