<?php

namespace App\Http\Controllers;

use App\Models\Pilgrim;
use App\Models\PilgrimPassport;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}

