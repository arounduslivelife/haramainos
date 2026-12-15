<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Package;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperationController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $packageId = $request->filled('package_id') ? (int) $request->query('package_id') : null;
        $package = $packageId
            ? Package::find($packageId)
            : Package::where('status', 'open')->orderBy('departure_date')->first();

        if (! $package) {
            return $this->ok(['package' => null, 'registrations' => []]);
        }

        $registrations = Registration::with(['pilgrim.activePassport', 'passport'])
            ->where('package_id', $package->id)
            ->whereIn('status', ['active', 'departed'])
            ->get()
            ->map(fn (Registration $r) => [
                'id' => $r->id,
                'registration_no' => $r->registration_no,
                'pilgrim_id' => $r->pilgrim_id,
                'full_name' => $r->pilgrim?->full_name,
                'nik' => $r->pilgrim?->nik,
                'no_kk' => $r->pilgrim?->no_kk,
                'gender' => $r->pilgrim?->gender,
                'room_type' => $r->room_type,
                'room_number' => $r->room_number,
                'seat_number' => $r->seat_number,
                'kemenhaj_id_card' => $r->kemenhaj_id_card,
                'luggage_number' => $r->luggage_number,
                'luggage_count' => (int) ($r->luggage_count ?? 1),
                'easy_passport_batch' => (bool) $r->easy_passport_batch,
                'vaccine_status' => $r->pilgrim?->vaccine_status ?? 'belum',
                'passport_number' => ($r->passport ?? $r->pilgrim?->activePassport)?->passport_number,
                'passport_validity' => $r->passportValidityStatus(),
            ])
            ->values();

        return $this->ok([
            'package' => [
                'id' => $package->id,
                'code' => $package->code,
                'name' => $package->name,
                'type' => strtoupper((string) ($package->type ?? 'UMROH')),
                'departure_date' => $package->departure_date?->format('Y-m-d'),
                'quota' => (int) $package->quota,
            ],
            'registrations' => $registrations,
        ]);
    }

    public function updateRegistrationOps(Request $request, Registration $registration): JsonResponse
    {
        $validated = $request->validate([
            'room_number' => ['nullable', 'string', 'max:30'],
            'seat_number' => ['nullable', 'string', 'max:30'],
            'kemenhaj_id_card' => ['nullable', 'string', 'max:60'],
            'luggage_number' => ['nullable', 'string', 'max:30'],
            'luggage_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'easy_passport_batch' => ['nullable', 'boolean'],
            'vaccine_status' => ['nullable', 'in:belum,aktif,expired'],
        ]);

        $regFields = collect($validated)->except('vaccine_status')->toArray();
        if (! empty($regFields)) {
            $registration->update($regFields);
        }

        if (isset($validated['vaccine_status']) && $registration->pilgrim) {
            $registration->pilgrim->update(['vaccine_status' => $validated['vaccine_status']]);
        }

        return $this->ok($registration->fresh(['pilgrim']), 'Data operasional jemaah berhasil diperbarui.');
    }
}

