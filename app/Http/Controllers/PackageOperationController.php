<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\ImmigrationOffice;
use App\Models\Package;
use App\Models\Registration;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PackageOperationController extends Controller
{
    public function index(Request $request): View
    {
        $packages = Package::withCount('registrations')
            ->orderByDesc('departure_date')
            ->get();

        $selectedPackage = null;
        if ($request->filled('package_id')) {
            $selectedPackage = $packages->firstWhere('id', (int) $request->query('package_id'));
        }
        if (! $selectedPackage) {
            $selectedPackage = $packages->firstWhere('status', 'open') ?? $packages->first();
        }

        $activeTab = $request->query('tab', 'matrix');
        if (! in_array($activeTab, ['matrix', 'room_seat', 'idcard', 'passport'], true)) {
            $activeTab = 'matrix';
        }

        $docItems = EquipmentItem::where('item_type', 'document')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $immigrationOffices = ImmigrationOffice::where('is_active', true)->orderBy('id')->get();
        $letterDefaults = [
            'kemenag_office' => (string) (Setting::getValue('travel_kemenag_office', '') ?? ''),
            'proxy_name' => (string) (Setting::getValue('proxy_receiver_name', '') ?? ''),
            'proxy_birth' => (string) (Setting::getValue('proxy_receiver_birth', '') ?? ''),
            'proxy_address' => (string) (Setting::getValue('proxy_receiver_address', '') ?? ''),
            'proxy_nik' => (string) (Setting::getValue('proxy_receiver_nik', '') ?? ''),
        ];

        $registrations = collect();
        $roomGroups = collect();
        $stats = [
            'total' => 0,
            'passport_issue' => 0,
            'vaccine_issue' => 0,
            'name_mismatch' => 0,
            'kemenhaj_ready' => 0,
            'easy_passport' => 0,
        ];

        if ($selectedPackage) {
            $registrations = Registration::with([
                'package',
                'pilgrim.activePassport',
                'passport',
                'equipments.equipmentItem',
            ])
                ->where('package_id', $selectedPackage->id)
                ->whereIn('status', ['active', 'departed'])
                ->get()
                ->sortBy(function (Registration $reg) {
                    $kk = $reg->pilgrim?->no_kk ?: 'ZZZZZZZZZZZZZZZZ';
                    $name = mb_strtoupper((string) $reg->pilgrim?->full_name);

                    return $kk . '|' . $name;
                })
                ->values();

            $stats['total'] = $registrations->count();

            foreach ($registrations as $reg) {
                $pStatus = $reg->passportValidityStatus();
                if (in_array($pStatus, ['missing', 'expired', 'expiring_soon'], true)) {
                    $stats['passport_issue']++;
                }

                $vStatus = $reg->pilgrim?->effectiveVaccineStatus($selectedPackage->departure_date) ?? 'belum';
                if ($vStatus !== 'aktif') {
                    $stats['vaccine_issue']++;
                }

                if (! empty($reg->nameDiscrepancies())) {
                    $stats['name_mismatch']++;
                }

                if (! empty($reg->kemenhaj_id)) {
                    $stats['kemenhaj_ready']++;
                }

                if ($reg->easy_passport_batch) {
                    $stats['easy_passport']++;
                }
            }

            $roomGroups = $registrations
                ->filter(fn (Registration $r) => ! empty($r->room_number))
                ->groupBy(fn (Registration $r) => strtoupper(trim((string) $r->room_number)))
                ->sortKeys();
        }

        return view('operations.index', compact(
            'packages',
            'selectedPackage',
            'activeTab',
            'registrations',
            'docItems',
            'immigrationOffices',
            'letterDefaults',
            'roomGroups',
            'stats'
        ));
    }

    public function saveRoomSeat(Request $request, Package $package): RedirectResponse
    {
        $rows = $request->input('rows', []);

        DB::transaction(function () use ($package, $rows) {
            $registrations = Registration::where('package_id', $package->id)
                ->whereIn('id', array_keys($rows))
                ->get()
                ->keyBy('id');

            foreach ($rows as $regId => $data) {
                $reg = $registrations->get((int) $regId);
                if (! $reg) {
                    continue;
                }

                $oldRoom = $reg->room_number;
                $newRoomType = in_array(strtolower((string) ($data['room_type'] ?? '')), ['quad', 'triple', 'double', 'quint'], true)
                    ? strtolower((string) $data['room_type'])
                    : $reg->room_type;
                $newRoom = trim((string) ($data['room_number'] ?? '')) ?: null;
                $newSeat = strtoupper(trim((string) ($data['seat_number'] ?? ''))) ?: null;
                $newRelation = strtoupper(trim((string) ($data['seat_relation'] ?? ''))) ?: null;

                // No. Koper otomatis merujuk ke Nomor Kamar jika belum di-override manual
                $newLuggage = $reg->luggage_number;
                if ($newRoom && (empty($newLuggage) || $newLuggage === $oldRoom)) {
                    $newLuggage = $newRoom;
                }

                $reg->update([
                    'room_type' => $newRoomType,
                    'room_number' => $newRoom,
                    'seat_number' => $newSeat,
                    'seat_relation' => $newRelation,
                    'luggage_number' => $newLuggage,
                ]);
            }

            ActivityLogger::log(
                action: 'update',
                module: 'operations',
                description: "Memperbarui Rooming List & Block Seat Pesawat pada paket {$package->name}.",
                subject: $package
            );
        });

        return redirect()->route('operations.index', ['package_id' => $package->id, 'tab' => 'room_seat'])
            ->with('success', 'Rooming List, Block Seat Pesawat, dan sinkronisasi Nomor Koper berhasil disimpan.');
    }

    public function saveIdCardLuggage(Request $request, Package $package): RedirectResponse
    {
        $rows = $request->input('rows', []);
        $checkedIds = array_map('intval', $request->input('checked_ids', []));

        DB::transaction(function () use ($package, $rows, $checkedIds) {
            $registrations = Registration::where('package_id', $package->id)
                ->whereIn('id', array_keys($rows))
                ->get()
                ->keyBy('id');

            foreach ($rows as $regId => $data) {
                $reg = $registrations->get((int) $regId);
                if (! $reg) {
                    continue;
                }

                $luggage = trim((string) ($data['luggage_number'] ?? '')) ?: $reg->room_number;
                $kemenhajId = trim((string) ($data['kemenhaj_id'] ?? '')) ?: null;

                $reg->update([
                    'luggage_number' => $luggage,
                    'kemenhaj_id' => $kemenhajId,
                    'id_card_checked' => in_array((int) $regId, $checkedIds, true),
                ]);
            }

            ActivityLogger::log(
                action: 'update',
                module: 'operations',
                description: "Memperbarui ID Card (SISKOPATUH Kemenhaj) & Nomor Koper pada paket {$package->name}.",
                subject: $package
            );
        });

        return redirect()->route('operations.index', ['package_id' => $package->id, 'tab' => 'idcard'])
            ->with('success', 'Data ID Card Kemenhaj & Nomor Koper berhasil disimpan.');
    }

    public function saveVaccines(Request $request, Package $package): RedirectResponse
    {
        $rows = $request->input('vaccines', []);

        DB::transaction(function () use ($package, $rows) {
            $registrations = Registration::with('pilgrim')
                ->where('package_id', $package->id)
                ->whereIn('id', array_keys($rows))
                ->get()
                ->keyBy('id');

            foreach ($rows as $regId => $data) {
                $reg = $registrations->get((int) $regId);
                if (! $reg || ! $reg->pilgrim) {
                    continue;
                }

                $status = in_array($data['vaccine_status'] ?? 'belum', ['belum', 'aktif', 'expired'], true)
                    ? $data['vaccine_status']
                    : 'belum';

                $reg->pilgrim->update([
                    'vaccine_status' => $status,
                    'vaccine_doses' => trim((string) ($data['vaccine_doses'] ?? '')) ?: null,
                    'vaccine_expiry_date' => ! empty($data['vaccine_expiry_date']) ? $data['vaccine_expiry_date'] : null,
                ]);

                // Sinkronisasi balik ke checklist dokumen DOC-VAKSIN
                if ($status === 'aktif') {
                    $vaksinDoc = $reg->equipments()
                        ->whereHas('equipmentItem', fn ($q) => $q->where('code', 'DOC-VAKSIN'))
                        ->first();
                    if ($vaksinDoc && ! $vaksinDoc->is_submitted) {
                        $vaksinDoc->update([
                            'is_submitted' => true,
                            'qty_handed_over' => 1,
                            'submitted_at' => now(),
                            'verified_by' => auth()->id(),
                        ]);
                    }
                }
            }

            ActivityLogger::log(
                action: 'update',
                module: 'operations',
                description: "Memperbarui data vaksin jemaah secara massal pada paket {$package->name}.",
                subject: $package
            );
        });

        return redirect()->route('operations.index', ['package_id' => $package->id, 'tab' => 'matrix'])
            ->with('success', 'Data vaksin jemaah berhasil diperbarui.');
    }

    public function saveEasyPassport(Request $request, Package $package): RedirectResponse
    {
        $selectedIds = array_map('intval', $request->input('easy_ids', []));

        DB::transaction(function () use ($package, $selectedIds) {
            Registration::where('package_id', $package->id)->update(['easy_passport_batch' => false]);

            if (! empty($selectedIds)) {
                Registration::where('package_id', $package->id)
                    ->whereIn('id', $selectedIds)
                    ->update(['easy_passport_batch' => true]);
            }

            ActivityLogger::log(
                action: 'update',
                module: 'operations',
                description: 'Memperbarui daftar pengajuan Easy Passport (' . count($selectedIds) . " jemaah) pada paket {$package->name}.",
                subject: $package
            );
        });

        return redirect()->route('operations.index', ['package_id' => $package->id, 'tab' => 'passport'])
            ->with('success', 'Daftar pengajuan Easy Passport (' . count($selectedIds) . ' jemaah) berhasil disimpan.');
    }

    /**
     * Quick input / update 1 dokumen jemaah langsung dari popup Matriks Operasional.
     */
    public function saveDocument(Request $request, Registration $registration, EquipmentItem $equipmentItem): RedirectResponse
    {
        $validated = $request->validate([
            'ownership' => ['nullable', 'in:self,company'],
            'is_submitted' => ['nullable', 'boolean'],
            'printed_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            // Field opsional khusus DOC-PASPOR
            'passport_number' => ['nullable', 'string', 'max:40'],
            'passport_name' => ['nullable', 'string', 'max:150'],
            'passport_issue_date' => ['nullable', 'date'],
            'passport_expiry_date' => ['nullable', 'date'],
            'passport_issuing_office' => ['nullable', 'string', 'max:120'],
            // Field opsional khusus DOC-VAKSIN
            'vaccine_status' => ['nullable', 'in:belum,aktif,expired'],
            'vaccine_expiry_date' => ['nullable', 'date'],
            'vaccine_doses' => ['nullable', 'string', 'max:80'],
        ]);

        $docEq = RegistrationEquipment::firstOrCreate(
            [
                'registration_id' => $registration->id,
                'equipment_item_id' => $equipmentItem->id,
            ],
            [
                'ownership' => $equipmentItem->code === 'DOC-VISA' ? 'company' : 'self',
                'qty_required' => 1,
                'qty_handed_over' => 0,
                'unit_hpp' => 0,
                'selling_price' => 0,
            ]
        );

        $filePath = $docEq->file_path;
        $ext = '';
        if ($request->hasFile('file')) {
            $ext = strtolower($request->file('file')->getClientOriginalExtension());
            $filePath = $request->file('file')->store('documents', 'public');
        }

        $ppNo = strtoupper(trim((string) ($validated['passport_number'] ?? '')));
        $isSubmitted = $request->hasFile('file')
            || ($equipmentItem->code === 'DOC-PASPOR' && $ppNo !== '')
            ? true
            : (bool) ($validated['is_submitted'] ?? false);

        if ($equipmentItem->code === 'DOC-VAKSIN' && ! empty($validated['vaccine_status'])) {
            $isSubmitted = $validated['vaccine_status'] === 'aktif';
        }

        $docEq->update([
            'ownership' => $validated['ownership'] ?? $docEq->ownership,
            'is_submitted' => $isSubmitted,
            'printed_name' => trim((string) ($validated['printed_name'] ?? '')) ?: null,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'file_path' => $filePath,
            'verified_by' => $isSubmitted ? $request->user()?->id : null,
            'submitted_at' => $isSubmitted ? now() : null,
        ]);

        // Sinkronisasi otomatis ke profil jemaah / paspor / vaksin
        $registration->load(['pilgrim.activePassport', 'passport']);
        $pilgrim = $registration->pilgrim;
        if ($pilgrim) {
            if ($equipmentItem->code === 'DOC-KTP' && $request->hasFile('file') && $ext !== 'pdf') {
                $pilgrim->update(['ktp_photo_path' => $filePath]);
            } elseif ($equipmentItem->code === 'DOC-PASPOR') {
                $pp = $registration->passport ?? $pilgrim->activePassport;
                if ($ppNo !== '') {
                    if ($pp) {
                        $pp->update([
                            'passport_number' => $ppNo,
                            'passport_name' => trim((string) ($validated['passport_name'] ?? '')) ?: $pp->passport_name,
                            'issuing_office' => trim((string) ($validated['passport_issuing_office'] ?? '')) ?: $pp->issuing_office,
                            'issue_date' => $validated['passport_issue_date'] ?? $pp->issue_date,
                            'expiry_date' => $validated['passport_expiry_date'] ?? $pp->expiry_date,
                            'photo_path' => ($request->hasFile('file') && $ext !== 'pdf') ? $filePath : $pp->photo_path,
                        ]);
                    } else {
                        $pilgrim->passports()->update(['is_active' => false]);
                        $pp = $pilgrim->passports()->create([
                            'passport_number' => $ppNo,
                            'passport_name' => trim((string) ($validated['passport_name'] ?? '')) ?: null,
                            'issuing_office' => trim((string) ($validated['passport_issuing_office'] ?? '')) ?: null,
                            'issue_date' => $validated['passport_issue_date'] ?? null,
                            'expiry_date' => $validated['passport_expiry_date'] ?? null,
                            'photo_path' => ($request->hasFile('file') && $ext !== 'pdf') ? $filePath : null,
                            'is_active' => true,
                        ]);
                    }
                    if ($registration->pilgrim_passport_id !== $pp->id) {
                        $registration->update(['pilgrim_passport_id' => $pp->id]);
                    }
                } elseif ($pp && $request->hasFile('file') && $ext !== 'pdf') {
                    $pp->update(['photo_path' => $filePath]);
                }
            } elseif ($equipmentItem->code === 'DOC-VAKSIN') {
                $pilgrim->update([
                    'vaccine_status' => $validated['vaccine_status'] ?? ($isSubmitted ? 'aktif' : 'belum'),
                    'vaccine_expiry_date' => $validated['vaccine_expiry_date'] ?? $pilgrim->vaccine_expiry_date,
                    'vaccine_doses' => array_key_exists('vaccine_doses', $validated)
                        ? (trim((string) ($validated['vaccine_doses'] ?? '')) ?: null)
                        : $pilgrim->vaccine_doses,
                ]);
            } elseif ($equipmentItem->code === 'DOC-POLIO' && $isSubmitted) {
                $doses = trim((string) ($pilgrim->vaccine_doses ?? ''));
                if ($doses === '') {
                    $pilgrim->update(['vaccine_doses' => 'Polio']);
                } elseif (! str_contains(strtolower($doses), 'polio')) {
                    $pilgrim->update(['vaccine_doses' => $doses . ' + Polio']);
                }
            }
        }

        ActivityLogger::log(
            action: 'update',
            module: 'operations',
            description: "Memperbarui dokumen {$equipmentItem->name} untuk {$pilgrim?->full_name} dari Matriks Operasional.",
            subject: $registration
        );

        return redirect()->route('operations.index', ['package_id' => $registration->package_id, 'tab' => 'matrix'])
            ->with('success', "Dokumen {$equipmentItem->name} untuk {$pilgrim?->full_name} berhasil disimpan.");
    }
}

