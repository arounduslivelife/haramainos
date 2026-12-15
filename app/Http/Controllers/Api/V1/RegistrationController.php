<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Registration;
use App\Models\RegistrationEquipment;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Registration::with(['pilgrim', 'package', 'passport'])->latest();

        if ($request->filled('package_id')) {
            $query->where('package_id', (int) $request->query('package_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('search')) {
            $s = trim((string) $request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('registration_no', 'like', "%{$s}%")
                    ->orWhereHas('pilgrim', fn ($pq) => $pq->where('full_name', 'like', "%{$s}%")->orWhere('nik', 'like', "%{$s}%"));
            });
        }

        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(fn (Registration $r) => [
            'id' => $r->id,
            'registration_no' => $r->registration_no,
            'status' => $r->status,
            'payment_status' => $r->payment_status,
            'equipment_status' => $r->equipment_status,
            'room_type' => $r->room_type,
            'room_number' => $r->room_number,
            'seat_number' => $r->seat_number,
            'total_price' => (float) $r->total_price,
            'total_paid' => (float) $r->total_paid,
            'remaining_balance' => (float) $r->remaining_balance,
            'pilgrim' => [
                'id' => $r->pilgrim?->id,
                'full_name' => $r->pilgrim?->full_name,
                'nik' => $r->pilgrim?->nik,
                'phone' => $r->pilgrim?->phone,
            ],
            'package' => [
                'id' => $r->package?->id,
                'code' => $r->package?->code,
                'name' => $r->package?->name,
                'type' => strtoupper((string) ($r->package?->type ?? 'UMROH')),
                'departure_date' => $r->package?->departure_date?->format('Y-m-d'),
            ],
        ]);

        return $this->paginated($paginator, $items);
    }

    public function show(Registration $registration): JsonResponse
    {
        $registration->load([
            'pilgrim.activePassport',
            'package',
            'passport',
            'equipments.equipmentItem',
            'payments.paymentMethod',
            'handovers.items.equipmentItem',
        ]);

        $docs = $registration->equipments
            ->filter(fn ($e) => $e->equipmentItem?->isDocument())
            ->map(fn ($d) => [
                'id' => $d->id,
                'code' => $d->equipmentItem?->code,
                'name' => $d->equipmentItem?->name,
                'ownership' => $d->ownership,
                'is_submitted' => (bool) $d->is_submitted,
                'printed_name' => $d->printed_name,
                'has_name_mismatch' => $d->hasNameMismatch($registration->pilgrim?->full_name),
                'notes' => $d->notes,
                'file_url' => $d->file_path ? asset('storage/' . $d->file_path) : null,
            ])->values();

        $goods = $registration->equipments
            ->filter(fn ($e) => ! $e->equipmentItem?->isDocument())
            ->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->equipmentItem?->name,
                'item_type' => $g->equipmentItem?->item_type,
                'ownership' => $g->ownership,
                'qty_required' => (int) $g->qty_required,
                'qty_handed_over' => (int) $g->qty_handed_over,
                'selling_price' => (float) $g->selling_price,
            ])->values();

        return $this->ok([
            'registration' => [
                'id' => $registration->id,
                'registration_no' => $registration->registration_no,
                'status' => $registration->status,
                'room_type' => $registration->room_type,
                'room_number' => $registration->room_number,
                'seat_number' => $registration->seat_number,
                'total_price' => (float) $registration->total_price,
                'total_price_fmt' => Format::rupiah($registration->total_price),
                'total_paid' => (float) $registration->total_paid,
                'total_paid_fmt' => Format::rupiah($registration->total_paid),
                'remaining_balance' => (float) $registration->remaining_balance,
                'remaining_balance_fmt' => Format::rupiah($registration->remaining_balance),
                'payment_status' => $registration->payment_status,
                'equipment_status' => $registration->equipment_status,
                'passport_validity' => $registration->passportValidityStatus(),
                'name_discrepancies' => $registration->nameDiscrepancies(),
                'print_url' => route('print.registration', $registration),
            ],
            'pilgrim' => $registration->pilgrim,
            'package' => $registration->package,
            'passport' => $registration->passport ?? $registration->pilgrim?->activePassport,
            'documents' => $docs,
            'equipments' => $goods,
            'payments' => $registration->payments,
            'handovers' => $registration->handovers,
        ]);
    }

    public function updateEquipmentDocument(
        Request $request,
        Registration $registration,
        RegistrationEquipment $registrationEquipment
    ): JsonResponse {
        if ($registrationEquipment->registration_id !== $registration->id) {
            return $this->error('Dokumen tidak cocok dengan registrasi ini.', 404);
        }

        $validated = $request->validate([
            'ownership' => ['nullable', 'in:self,company'],
            'is_submitted' => ['nullable', 'boolean'],
            'printed_name' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $filePath = $registrationEquipment->file_path;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('documents', 'public');
        }

        $isSubmitted = array_key_exists('is_submitted', $validated)
            ? (bool) $validated['is_submitted']
            : ($request->hasFile('file') ? true : (bool) $registrationEquipment->is_submitted);

        $registrationEquipment->update([
            'ownership' => $validated['ownership'] ?? $registrationEquipment->ownership,
            'is_submitted' => $isSubmitted,
            'printed_name' => $validated['printed_name'] ?? $registrationEquipment->printed_name,
            'notes' => $validated['notes'] ?? $registrationEquipment->notes,
            'file_path' => $filePath,
            'verified_by' => $isSubmitted ? $request->user()?->id : null,
            'verified_at' => $isSubmitted ? now() : null,
        ]);

        // Sinkronisasi 2 arah DOC-VAKSIN -> pilgrims.vaccine_status
        $registrationEquipment->load('equipmentItem');
        if ($registrationEquipment->equipmentItem?->code === 'DOC-VAKSIN' && $registration->pilgrim) {
            $registration->pilgrim->update([
                'vaccine_status' => $isSubmitted ? 'aktif' : 'belum',
            ]);
        }

        return $this->ok([
            'id' => $registrationEquipment->id,
            'is_submitted' => (bool) $registrationEquipment->is_submitted,
            'ownership' => $registrationEquipment->ownership,
            'file_url' => $registrationEquipment->file_path ? asset('storage/' . $registrationEquipment->file_path) : null,
        ], 'Status dokumen berhasil diperbarui.');
    }
}

