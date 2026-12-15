<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\PilgrimController as WebPilgrimController;
use App\Models\Pilgrim;
use App\Models\PilgrimPassport;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PilgrimController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Pilgrim::with('activePassport')
            ->withCount(['registrations', 'savingLedgers'])
            ->latest();

        if ($request->filled('search')) {
            $s = trim((string) $request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('full_name', 'like', "%{$s}%")
                    ->orWhere('nik', 'like', "%{$s}%")
                    ->orWhere('no_kk', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(fn (Pilgrim $p) => [
            'id' => $p->id,
            'nik' => $p->nik,
            'no_kk' => $p->no_kk,
            'full_name' => $p->full_name,
            'gender' => $p->gender,
            'phone' => $p->phone,
            'vaccine_status' => $p->vaccine_status ?? 'belum',
            'savings_balance' => (float) $p->savings_balance,
            'transactions_count' => (int) $p->registrations_count + (int) $p->saving_ledgers_count,
            'active_passport' => $p->activePassport ? [
                'id' => $p->activePassport->id,
                'passport_number' => $p->activePassport->passport_number,
                'expiry_date' => $p->activePassport->expiry_date?->format('Y-m-d'),
            ] : null,
        ]);

        return $this->paginated($paginator, $items);
    }

    public function show(Pilgrim $pilgrim): JsonResponse
    {
        $pilgrim->load([
            'passports' => fn ($q) => $q->latest('is_active')->latest('id'),
            'registrations.package',
            'savingLedgers' => fn ($q) => $q->latest()->limit(20),
        ]);

        return $this->ok([
            'pilgrim' => array_merge($pilgrim->toArray(), [
                'age' => $pilgrim->age,
                'ktp_photo_url' => $pilgrim->ktp_photo_path ? asset('storage/' . $pilgrim->ktp_photo_path) : null,
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20', 'unique:pilgrims,nik'],
            'no_kk' => ['nullable', 'string', 'max:20'],
            'full_name' => ['required', 'string', 'max:180'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'grandfather_name' => ['nullable', 'string', 'max:150'],
            'ktp_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $ktpPath = $request->hasFile('ktp_photo') ? $request->file('ktp_photo')->store('ktp', 'public') : null;

        $pilgrim = Pilgrim::create([
            'nik' => preg_replace('/\D/', '', $validated['nik']) ?: $validated['nik'],
            'no_kk' => ! empty($validated['no_kk']) ? (preg_replace('/\D/', '', $validated['no_kk']) ?: $validated['no_kk']) : null,
            'full_name' => $validated['full_name'],
            'gender' => $validated['gender'],
            'birth_place' => $validated['birth_place'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'occupation' => $validated['occupation'] ?? null,
            'father_name' => $validated['father_name'] ?? null,
            'mother_name' => $validated['mother_name'] ?? null,
            'grandfather_name' => $validated['grandfather_name'] ?? null,
            'ktp_photo_path' => $ktpPath,
        ]);

        ActivityLogger::log('create', 'pilgrims_api', "Menambahkan jemaah via API: {$pilgrim->full_name} ({$pilgrim->nik}).", $pilgrim);

        return $this->created($pilgrim, 'Data jemaah berhasil disimpan.');
    }

    public function update(Request $request, Pilgrim $pilgrim): JsonResponse
    {
        $validated = $request->validate([
            'no_kk' => ['nullable', 'string', 'max:20'],
            'full_name' => ['sometimes', 'required', 'string', 'max:180'],
            'gender' => ['sometimes', 'required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'grandfather_name' => ['nullable', 'string', 'max:150'],
            'vaccine_status' => ['nullable', 'in:belum,aktif,expired'],
            'notes' => ['nullable', 'string'],
        ]);

        $pilgrim->update($validated);

        return $this->ok($pilgrim->fresh(), 'Data jemaah berhasil diperbarui.');
    }

    public function lookupByNik(Request $request): JsonResponse
    {
        $res = app(WebPilgrimController::class)->lookupByNik($request);

        return $this->ok(json_decode($res->getContent(), true));
    }

    public function search(Request $request): JsonResponse
    {
        $res = app(WebPilgrimController::class)->search($request);

        return $this->ok(json_decode($res->getContent(), true));
    }

    public function storePassport(Request $request, Pilgrim $pilgrim): JsonResponse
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

        $passport = DB::transaction(function () use ($pilgrim, $validated, $request) {
            $makeActive = (bool) ($validated['is_active'] ?? true);
            if ($makeActive) {
                $pilgrim->passports()->update(['is_active' => false]);
            }
            $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('passports', 'public') : null;

            return $pilgrim->passports()->create([
                'passport_number' => strtoupper(trim($validated['passport_number'])),
                'passport_name' => $validated['passport_name'] ?? null,
                'issuing_office' => $validated['issuing_office'] ?? null,
                'issue_date' => $validated['issue_date'] ?? null,
                'expiry_date' => $validated['expiry_date'] ?? null,
                'photo_path' => $photoPath,
                'is_active' => $makeActive,
            ]);
        });

        return $this->created($passport, 'Paspor berhasil ditambahkan.');
    }

    public function activatePassport(Pilgrim $pilgrim, PilgrimPassport $passport): JsonResponse
    {
        if ($passport->pilgrim_id !== $pilgrim->id) {
            return $this->error('Paspor tidak milik jemaah ini.', 404);
        }

        DB::transaction(function () use ($pilgrim, $passport) {
            $pilgrim->passports()->update(['is_active' => false]);
            $passport->update(['is_active' => true]);
            $pilgrim->registrations()->where('status', 'active')->whereNull('pilgrim_passport_id')
                ->update(['pilgrim_passport_id' => $passport->id]);
        });

        return $this->ok($passport->fresh(), 'Paspor aktif berhasil diperbarui.');
    }
}

