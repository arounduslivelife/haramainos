<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\Package;
use App\Models\Pilgrim;
use App\Models\PilgrimSavingLedger;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\RegistrationEquipment;
use App\Models\RegistrationPackageHistory;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\JournalService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Registration::with(['package', 'pilgrim', 'passport'])
            ->latest();

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('registration_no', 'like', "%{$s}%")
                    ->orWhereHas('pilgrim', function ($pq) use ($s) {
                        $pq->where('full_name', 'like', "%{$s}%")
                            ->orWhere('nik', 'like', "%{$s}%")
                            ->orWhere('no_kk', 'like', "%{$s}%");
                    });
            });
        }

        if ($request->filled('package_id')) {
            $query->where('package_id', $request->integer('package_id'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        if ($request->filled('equipment_status')) {
            $query->where('equipment_status', $request->string('equipment_status')->toString());
        }

        $registrations = $query->paginate(15)->withQueryString();
        $packages = Package::orderByDesc('departure_date')->get(['id', 'code', 'name']);

        // Jemaah yang belum memiliki paket aktif (termasuk yang baru setor Tabungan)
        $unassignedQuery = Pilgrim::with('activePassport')
            ->whereDoesntHave('registrations', fn ($q) => $q->whereIn('status', ['active', 'departed']))
            ->orderByDesc('savings_balance')
            ->latest('id');

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $unassignedQuery->where(function ($q) use ($s) {
                $q->where('full_name', 'like', "%{$s}%")
                    ->orWhere('nik', 'like', "%{$s}%")
                    ->orWhere('no_kk', 'like', "%{$s}%");
            });
        }

        $unassignedPilgrims = ($request->filled('package_id') || $request->filled('payment_status') || $request->filled('equipment_status'))
            ? collect()
            : $unassignedQuery->get();

        return view('registrations.index', compact('registrations', 'packages', 'unassignedPilgrims'));
    }

    public function create(Request $request): View
    {
        $packages = Package::with('equipments')
            ->where('status', 'open')
            ->orderBy('departure_date')
            ->get();

        $stockedItems = EquipmentItem::where('item_type', 'stocked')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $nonStockedItems = EquipmentItem::where('item_type', 'non_stocked')
            ->where('is_active', true)
            ->orderBy('selling_price')
            ->get();

        $packagesJson = $packages->mapWithKeys(fn ($p) => [
            $p->id => [
                'id' => $p->id,
                'name' => $p->name,
                'base_price' => (float) $p->base_price,
                'default_room_type' => $p->default_room_type,
                'departure_date' => $p->departure_date->format('d M Y'),
                'equipments' => $p->equipments->mapWithKeys(fn ($pe) => [
                    $pe->equipment_item_id => [
                        'qty' => (int) $pe->default_qty,
                        'target_gender' => $pe->target_gender ?? 'all',
                    ],
                ]),
            ],
        ]);

        $stockedJson = $stockedItems->map(fn ($i) => [
            'id' => $i->id,
            'code' => $i->code,
            'name' => $i->name,
            'stock_qty' => (int) $i->stock_qty,
            'avg_hpp' => (float) $i->avg_hpp,
            'target_gender' => $i->target_gender ?? 'all',
        ])->values();

        $nonStockedJson = $nonStockedItems->mapWithKeys(fn ($i) => [
            $i->id => [
                'id' => $i->id,
                'name' => $i->name,
                'selling_price' => (float) $i->selling_price,
            ],
        ]);

        $documentItems = EquipmentItem::where('item_type', 'document')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $preselectedPilgrim = null;
        if ($request->filled('pilgrim_id')) {
            $preselectedPilgrim = Pilgrim::with('activePassport')->find($request->integer('pilgrim_id'));
        }

        return view('registrations.create', [
            'packages' => $packages,
            'stockedItems' => $stockedItems,
            'stockedJson' => $stockedJson,
            'nonStockedItems' => $nonStockedItems,
            'documentItems' => $documentItems,
            'packagesJson' => $packagesJson,
            'nonStockedJson' => $nonStockedJson,
            'preselectedPilgrim' => $preselectedPilgrim,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mode = $request->input('registration_mode', 'package') === 'savings_only' ? 'savings_only' : 'package';

        $validated = $request->validate([
            'registration_mode' => ['nullable', 'in:package,savings_only'],
            'package_id' => [$mode === 'package' ? 'required' : 'nullable', 'exists:packages,id'],
            // Unified pilgrim fields by NIK
            'nik' => ['required', 'string', 'max:20'],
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
            'haji_history' => ['nullable', 'in:belum,1_kali,2_kali,lebih_3_kali'],
            'umroh_history' => ['nullable', 'in:belum,1_kali,2_kali,lebih_3_kali'],
            'medical_history' => ['nullable', 'string'],
            'ktp_photo' => ['nullable', 'image', 'max:5120'],
            // Mahrom, kursi roda & referensi (generik, tanpa brand)
            'mahrom_name' => ['nullable', 'string', 'max:150'],
            'mahrom_relation' => ['nullable', 'string', 'max:50'],
            'needs_wheelchair' => ['nullable', 'boolean'],
            'referral_source' => ['nullable', 'string', 'max:60'],
            'referral_name' => ['nullable', 'string', 'max:150'],
            // Optional inline passport
            'new_passport_number' => ['nullable', 'string', 'max:40'],
            'new_passport_expiry' => ['nullable', 'date'],
            // Equipment & pricing
            'equipment_ownership' => ['nullable', 'array'],
            'equipment_qty' => ['nullable', 'array'],
            'addon_items' => ['nullable', 'array'],
            'addon_items.*' => ['integer', 'exists:equipment_items,id'],
            'discount_amount' => ['nullable', 'string'],
            'use_savings_amount' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        // Mode: Belum Pilih Paket (Daftar Jemaah / Tabungan Umroh)
        if ($mode === 'savings_only') {
            $pilgrim = DB::transaction(function () use ($validated, $request) {
                $cleanNik = preg_replace('/\D/', '', (string) $validated['nik']) ?: trim($validated['nik']);
                $cleanKk = ! empty($validated['no_kk']) ? (preg_replace('/\D/', '', $validated['no_kk']) ?: trim($validated['no_kk'])) : null;
                $ktpPath = $request->hasFile('ktp_photo')
                    ? $request->file('ktp_photo')->store('ktp', 'public')
                    : null;

                $pilgrim = Pilgrim::where('nik', $cleanNik)->first();
                if ($pilgrim) {
                    $pilgrim->update([
                        'full_name' => $validated['full_name'],
                        'no_kk' => $cleanKk ?? $pilgrim->no_kk,
                        'gender' => $validated['gender'],
                        'birth_place' => $validated['birth_place'] ?? $pilgrim->birth_place,
                        'birth_date' => $validated['birth_date'] ?? $pilgrim->birth_date,
                        'address' => $validated['address'] ?? $pilgrim->address,
                        'phone' => $validated['phone'] ?? $pilgrim->phone,
                        'occupation' => $validated['occupation'] ?? $pilgrim->occupation,
                        'father_name' => $validated['father_name'] ?? $pilgrim->father_name,
                        'mother_name' => $validated['mother_name'] ?? $pilgrim->mother_name,
                        'grandfather_name' => $validated['grandfather_name'] ?? $pilgrim->grandfather_name,
                        'haji_history' => $validated['haji_history'] ?? $pilgrim->haji_history,
                        'umroh_history' => $validated['umroh_history'] ?? $pilgrim->umroh_history,
                        'medical_history' => $validated['medical_history'] ?? $pilgrim->medical_history,
                        'ktp_photo_path' => $ktpPath ?? $pilgrim->ktp_photo_path,
                    ]);
                } else {
                    $pilgrim = Pilgrim::create([
                        'nik' => $cleanNik,
                        'no_kk' => $cleanKk,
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
                        'haji_history' => $validated['haji_history'] ?? 'belum',
                        'umroh_history' => $validated['umroh_history'] ?? 'belum',
                        'medical_history' => $validated['medical_history'] ?? null,
                        'ktp_photo_path' => $ktpPath,
                    ]);
                }

                if (! empty($validated['new_passport_number'])) {
                    $pilgrim->passports()->update(['is_active' => false]);
                    $pilgrim->passports()->create([
                        'passport_number' => strtoupper(trim($validated['new_passport_number'])),
                        'expiry_date' => $validated['new_passport_expiry'] ?? null,
                        'is_active' => true,
                    ]);
                }

                ActivityLogger::log(
                    action: 'create',
                    module: 'registrations',
                    description: "Registrasi jemaah (Belum Pilih Paket / Tabungan): {$pilgrim->full_name} (NIK: {$pilgrim->nik}).",
                    subject: $pilgrim
                );

                return $pilgrim;
            });

            return redirect()->route('payments.create', ['pilgrim_id' => $pilgrim->id])
                ->with('success', "Registrasi {$pilgrim->full_name} (Belum Pilih Paket) berhasil disimpan! Silakan buat Kwitansi di bawah jika ingin mencatat setoran tabungan.");
        }

        $package = Package::findOrFail($validated['package_id']);

        // Cegah registrasi ganda untuk jemaah yang sama pada paket yang sama (server-side guard)
        $cleanNikCheck = preg_replace('/\D/', '', (string) $validated['nik']) ?: trim($validated['nik']);
        $existingPilgrim = Pilgrim::where('nik', $cleanNikCheck)->first();
        if ($existingPilgrim) {
            $duplicateReg = Registration::where('package_id', $package->id)
                ->where('pilgrim_id', $existingPilgrim->id)
                ->where('status', 'active')
                ->first();
            if ($duplicateReg) {
                return redirect()->route('registrations.show', $duplicateReg)
                    ->with('error', "Jemaah {$existingPilgrim->full_name} sudah terdaftar pada paket {$package->name} ({$duplicateReg->registration_no}).");
            }
        }

        $registration = DB::transaction(function () use ($validated, $request, $package) {
            // 1. Resolve Pilgrim automatically by NIK (find existing or create new)
            $cleanNik = preg_replace('/\D/', '', (string) $validated['nik']) ?: trim($validated['nik']);
            $cleanKk = ! empty($validated['no_kk']) ? (preg_replace('/\D/', '', $validated['no_kk']) ?: trim($validated['no_kk'])) : null;

            $pilgrim = Pilgrim::with('activePassport')->where('nik', $cleanNik)->first();

            $ktpPath = $request->hasFile('ktp_photo')
                ? $request->file('ktp_photo')->store('ktp', 'public')
                : null;

            if ($pilgrim) {
                $pilgrim->update([
                    'full_name' => $validated['full_name'],
                    'no_kk' => $cleanKk ?? $pilgrim->no_kk,
                    'gender' => $validated['gender'],
                    'birth_place' => $validated['birth_place'] ?? $pilgrim->birth_place,
                    'birth_date' => $validated['birth_date'] ?? $pilgrim->birth_date,
                    'address' => $validated['address'] ?? $pilgrim->address,
                    'phone' => $validated['phone'] ?? $pilgrim->phone,
                    'occupation' => $validated['occupation'] ?? $pilgrim->occupation,
                    'father_name' => $validated['father_name'] ?? $pilgrim->father_name,
                    'mother_name' => $validated['mother_name'] ?? $pilgrim->mother_name,
                    'grandfather_name' => $validated['grandfather_name'] ?? $pilgrim->grandfather_name,
                    'haji_history' => $validated['haji_history'] ?? $pilgrim->haji_history,
                    'umroh_history' => $validated['umroh_history'] ?? $pilgrim->umroh_history,
                    'medical_history' => $validated['medical_history'] ?? $pilgrim->medical_history,
                    'ktp_photo_path' => $ktpPath ?? $pilgrim->ktp_photo_path,
                ]);
            } else {
                $pilgrim = Pilgrim::create([
                    'nik' => $cleanNik,
                    'no_kk' => $cleanKk,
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
                    'haji_history' => $validated['haji_history'] ?? 'belum',
                    'umroh_history' => $validated['umroh_history'] ?? 'belum',
                    'medical_history' => $validated['medical_history'] ?? null,
                    'ktp_photo_path' => $ktpPath,
                ]);
            }

            // 2. Resolve Active Passport (historical snapshot)
            $activePassport = $pilgrim->activePassport;
            if (! empty($validated['new_passport_number'])) {
                $pilgrim->passports()->update(['is_active' => false]);
                $activePassport = $pilgrim->passports()->create([
                    'passport_number' => strtoupper(trim($validated['new_passport_number'])),
                    'expiry_date' => $validated['new_passport_expiry'] ?? null,
                    'is_active' => true,
                ]);
            }

            // 3. Pricing: Base + Multi-select Non-Stocked Add-ons (Upgrade Kamar, Jasa Paspor, Visa, dll) - Discount
            $basePrice = (float) $package->base_price;
            $addonTotal = 0.0;
            $roomType = $package->default_room_type;
            $selectedAddonItems = collect();

            $addonIds = array_map('intval', $request->input('addon_items', []));
            if (! empty($addonIds)) {
                $selectedAddonItems = EquipmentItem::where('item_type', 'non_stocked')
                    ->whereIn('id', $addonIds)
                    ->get();

                foreach ($selectedAddonItems as $addon) {
                    $addonTotal += (float) $addon->selling_price;
                    if (stripos($addon->name, 'kamar') !== false || stripos($addon->name, 'triple') !== false || stripos($addon->name, 'double') !== false) {
                        $roomType = $addon->name;
                    }
                }
            }

            $discount = Format::parseRupiah($validated['discount_amount'] ?? 0);
            $totalPrice = max(0, $basePrice + $addonTotal - $discount);

            // 4. Generate Registration No
            $prefix = Setting::getValue('registration_prefix', 'REG') . '-' . date('Ym') . '-';
            $lastNo = Registration::where('registration_no', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->value('registration_no');
            $nextSeq = $lastNo ? ((int) substr($lastNo, -4) + 1) : 1;
            $regNo = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            // 5. Determine initial equipment status
            $ownerships = $request->input('equipment_ownership', []);
            $qtys = $request->input('equipment_qty', []);
            $hasCompanyStockedItem = false;

            $stockedMap = EquipmentItem::where('item_type', 'stocked')
                ->whereIn('id', array_keys($ownerships))
                ->get()
                ->keyBy('id');

            foreach ($ownerships as $eqId => $own) {
                if ($own === 'company' && isset($stockedMap[$eqId])) {
                    $hasCompanyStockedItem = true;
                }
            }

            $registration = Registration::create([
                'registration_no' => $regNo,
                'package_id' => $package->id,
                'pilgrim_id' => $pilgrim->id,
                'pilgrim_passport_id' => $activePassport?->id,
                'room_type' => $roomType,
                'mahrom_name' => $validated['mahrom_name'] ?? null,
                'mahrom_relation' => $validated['mahrom_relation'] ?? null,
                'needs_wheelchair' => $request->boolean('needs_wheelchair', false),
                'referral_source' => $validated['referral_source'] ?? null,
                'referral_name' => $validated['referral_name'] ?? null,
                'base_price' => $basePrice,
                'addon_total' => $addonTotal,
                'discount_amount' => $discount,
                'total_price' => $totalPrice,
                'total_paid' => 0,
                'remaining_balance' => $totalPrice,
                'payment_status' => $totalPrice <= 0 ? 'paid' : 'unpaid',
                'equipment_status' => $hasCompanyStockedItem ? 'pending' : 'completed',
                'status' => 'active',
                'registered_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // 6. Save Stocked Equipments (HPP only charged for company-owned stocked items)
            foreach ($ownerships as $eqId => $own) {
                if (! isset($stockedMap[$eqId])) {
                    continue;
                }
                $eqItem = $stockedMap[$eqId];
                $qty = max(1, (int) ($qtys[$eqId] ?? 1));
                $isCompany = $own === 'company';

                $registration->equipments()->create([
                    'equipment_item_id' => $eqItem->id,
                    'ownership' => $isCompany ? 'company' : 'self',
                    'qty_required' => $qty,
                    'qty_handed_over' => 0,
                    'unit_hpp' => $isCompany ? (float) $eqItem->avg_hpp : 0,
                    'extra_price' => 0,
                ]);
            }

            // 7. Save Non-Stocked Add-on Items (Upgrade Kamar, Jasa Paspor, Jasa Visa, dll)
            foreach ($selectedAddonItems as $addon) {
                $registration->equipments()->create([
                    'equipment_item_id' => $addon->id,
                    'ownership' => 'company',
                    'qty_required' => 1,
                    'qty_handed_over' => 1,
                    'unit_hpp' => 0,
                    'extra_price' => (float) $addon->selling_price,
                ]);
            }

            // 8. Save Document Equipment Items (Diurus Perusahaan [company] vs Sudah Punya [self], include paket)
            $docOwnerships = $request->input('doc_ownership', []);
            $docPrintedNames = $request->input('doc_printed_name', []);
            $submittedDocIds = array_map('intval', $request->input('submitted_docs', []));
            $docFiles = $request->file('doc_files', []);
            $docItems = EquipmentItem::where('item_type', 'document')->where('is_active', true)->orderBy('code')->get();

            foreach ($docItems as $docItem) {
                $uploadedFile = $docFiles[$docItem->id] ?? null;
                $filePath = $uploadedFile ? $uploadedFile->store('documents', 'public') : null;
                $isSubmitted = in_array($docItem->id, $submittedDocIds, true) || ! is_null($filePath);
                $ownership = ($docOwnerships[$docItem->id] ?? 'self') === 'company' ? 'company' : 'self';
                $printedName = trim((string) ($docPrintedNames[$docItem->id] ?? ''));

                $registration->equipments()->create([
                    'equipment_item_id' => $docItem->id,
                    'ownership' => $ownership,
                    'qty_required' => 1,
                    'qty_handed_over' => $isSubmitted ? 1 : 0,
                    'unit_hpp' => 0,
                    'extra_price' => 0,
                    'is_submitted' => $isSubmitted,
                    'file_path' => $filePath,
                    'submitted_at' => $isSubmitted ? now() : null,
                    'verified_by' => $isSubmitted ? Auth::id() : null,
                    'printed_name' => $printedName !== '' ? $printedName : null,
                ]);

                if ($docItem->code === 'DOC-VAKSIN' && $isSubmitted && $pilgrim->vaccine_status === 'belum') {
                    $pilgrim->update(['vaccine_status' => 'aktif']);
                }
            }

            // 9. Potong Saldo Tabungan Jemaah (jika diminta) untuk bayar paket ini
            $requestedSavings = Format::parseRupiah($validated['use_savings_amount'] ?? 0);
            $availableSavings = (float) $pilgrim->savings_balance;
            $appliedSavings = min($requestedSavings, $availableSavings, $totalPrice);

            if ($appliedSavings > 0) {
                $newSavingsBalance = max(0, round($availableSavings - $appliedSavings, 2));
                $pilgrim->update(['savings_balance' => $newSavingsBalance]);

                $newRemaining = max(0, round($totalPrice - $appliedSavings, 2));
                $registration->update([
                    'total_paid' => $appliedSavings,
                    'remaining_balance' => $newRemaining,
                    'payment_status' => $newRemaining <= 0 ? 'paid' : 'dp',
                ]);

                PilgrimSavingLedger::create([
                    'pilgrim_id' => $pilgrim->id,
                    'registration_id' => $registration->id,
                    'direction' => 'out',
                    'amount' => $appliedSavings,
                    'balance_after' => $newSavingsBalance,
                    'description' => "Penggunaan saldo tabungan untuk registrasi {$regNo} ({$package->name})",
                    'created_by' => Auth::id(),
                ]);

                JournalService::record(
                    entryDate: now()->toDateString(),
                    description: "Penggunaan Tabungan Jemaah {$pilgrim->full_name} untuk {$regNo} ({$package->name})",
                    lines: [
                        [
                            'coa_id' => JournalService::coaIdByCode('2102'),
                            'debit' => $appliedSavings,
                            'credit' => 0,
                            'memo' => "Pencairan tabungan {$pilgrim->full_name}",
                        ],
                        [
                            'coa_id' => JournalService::coaIdByCode('2101'),
                            'debit' => 0,
                            'credit' => $appliedSavings,
                            'memo' => "Uang muka paket {$regNo}",
                        ],
                    ],
                    referenceType: Registration::class,
                    referenceId: $registration->id
                );
            }

            ActivityLogger::log(
                action: 'create',
                module: 'registrations',
                description: "Mendaftarkan jemaah {$pilgrim->full_name} ke paket {$package->name} ({$regNo}) — Total Tagihan: " . Format::rupiah($totalPrice) . ($appliedSavings > 0 ? ' (Pakai Tabungan: ' . Format::rupiah($appliedSavings) . ').' : '.'),
                subject: $registration,
                newValues: $registration->toArray()
            );

            return $registration;
        });

        return redirect()->route('registrations.show', $registration)
            ->with('success', "Transaksi {$registration->registration_no} berhasil disimpan!");
    }

    public function show(Registration $registration): View
    {
        $registration->load([
            'package',
            'pilgrim.passports',
            'passport',
            'registrar',
            'equipments.equipmentItem',
            'documents.documentType',
            'documents.verifier',
            'packageHistories.oldPackage',
            'packageHistories.newPackage',
            'packageHistories.changer',
            'handovers.officer',
            'handovers.items.equipmentItem',
            'payments.paymentMethod',
            'payments.receiver',
        ]);

        $availablePackages = Package::where('status', 'open')
            ->where('id', '!=', $registration->package_id)
            ->orderBy('departure_date')
            ->get();

        return view('registrations.show', compact('registration', 'availablePackages'));
    }

    public function updateDocument(Request $request, Registration $registration, RegistrationDocument $document): RedirectResponse
    {
        abort_unless($document->registration_id === $registration->id, 404);

        $validated = $request->validate([
            'is_submitted' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $document->only(['is_submitted', 'file_path', 'notes']);
        $filePath = $document->file_path;

        if ($request->hasFile('file')) {
            if ($filePath) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file')->store('documents', 'public');
        }

        $submitted = $request->boolean('is_submitted', false) || $request->hasFile('file');

        $document->update([
            'is_submitted' => $submitted,
            'file_path' => $filePath,
            'submitted_at' => $submitted ? ($document->submitted_at ?? now()) : null,
            'verified_by' => $submitted ? Auth::id() : null,
            'notes' => $validated['notes'] ?? $document->notes,
        ]);

        $docName = $document->documentType?->name ?? 'Dokumen';
        ActivityLogger::log(
            action: 'update',
            module: 'registration_documents',
            description: "Memperbarui checklist dokumen {$docName} untuk transaksi {$registration->registration_no} (" . ($submitted ? 'Lengkap' : 'Belum') . ').',
            subject: $document,
            oldValues: $old,
            newValues: $document->only(['is_submitted', 'file_path', 'notes'])
        );

        return redirect()->route('registrations.show', $registration)
            ->with('success', "Checklist dokumen {$docName} berhasil diperbarui.");
    }

    public function updateEquipmentDocument(Request $request, Registration $registration, RegistrationEquipment $registrationEquipment): RedirectResponse
    {
        abort_unless($registrationEquipment->registration_id === $registration->id, 404);

        $validated = $request->validate([
            'ownership' => ['required', 'in:company,self'],
            'is_submitted' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:255'],
            'printed_name' => ['nullable', 'string', 'max:150'],
        ]);

        $old = $registrationEquipment->only(['ownership', 'is_submitted', 'file_path', 'notes', 'printed_name']);
        $filePath = $registrationEquipment->file_path;

        if ($request->hasFile('file')) {
            if ($filePath) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file')->store('documents', 'public');
        }

        $submitted = $request->boolean('is_submitted', false) || $request->hasFile('file');

        $registrationEquipment->update([
            'ownership' => $validated['ownership'],
            'is_submitted' => $submitted,
            'qty_handed_over' => $submitted ? 1 : 0,
            'file_path' => $filePath,
            'submitted_at' => $submitted ? ($registrationEquipment->submitted_at ?? now()) : null,
            'verified_by' => $submitted ? Auth::id() : null,
            'notes' => $validated['notes'] ?? $registrationEquipment->notes,
            'printed_name' => array_key_exists('printed_name', $validated)
                ? (trim((string) $validated['printed_name']) ?: null)
                : $registrationEquipment->printed_name,
        ]);

        // Sinkronisasi otomatis DOC-VAKSIN -> status vaksin di profil jemaah
        if ($registrationEquipment->equipmentItem?->code === 'DOC-VAKSIN' && $submitted && $registration->pilgrim?->vaccine_status === 'belum') {
            $registration->pilgrim->update(['vaccine_status' => 'aktif']);
        }

        $docName = $registrationEquipment->equipmentItem?->name ?? 'Dokumen';
        $modeLabel = $validated['ownership'] === 'company' ? 'Diurus Perusahaan' : 'Sudah Punya';

        ActivityLogger::log(
            action: 'update',
            module: 'registration_documents',
            description: "Memperbarui dokumen {$docName} transaksi {$registration->registration_no} ({$modeLabel} — " . ($submitted ? 'Selesai/Lengkap' : 'Belum') . ').',
            subject: $registrationEquipment,
            oldValues: $old,
            newValues: $registrationEquipment->only(['ownership', 'is_submitted', 'file_path', 'notes'])
        );

        return redirect()->route('registrations.show', $registration)
            ->with('success', "Status dokumen {$docName} berhasil diperbarui.");
    }

    public function switchPackage(Request $request, Registration $registration): RedirectResponse
    {
        if ($registration->status === 'departed') {
            return back()->with('error', 'Transaksi yang sudah berangkat tidak dapat diganti paketnya.');
        }

        $validated = $request->validate([
            'new_package_id' => ['required', 'exists:packages,id', 'different:current_package_id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $newPackage = Package::findOrFail($validated['new_package_id']);

        if ($newPackage->id === $registration->package_id) {
            return back()->with('error', 'Paket tujuan harus berbeda dari paket saat ini.');
        }

        DB::transaction(function () use ($registration, $newPackage, $validated) {
            $oldPackage = $registration->package;
            $oldTotal = (float) $registration->total_price;

            $newBasePrice = (float) $newPackage->base_price;
            $newTotal = max(0, $newBasePrice + (float) $registration->addon_total - (float) $registration->discount_amount);
            $totalPaid = (float) $registration->total_paid;
            $remaining = max(0, $newTotal - $totalPaid);

            $paymentStatus = 'unpaid';
            if ($remaining <= 0 && $newTotal > 0) {
                $paymentStatus = 'paid';
            } elseif ($totalPaid > 0) {
                $paymentStatus = $registration->payments()->count() <= 1 ? 'dp' : 'partial';
            }

            RegistrationPackageHistory::create([
                'registration_id' => $registration->id,
                'old_package_id' => $oldPackage->id,
                'new_package_id' => $newPackage->id,
                'old_total_price' => $oldTotal,
                'new_total_price' => $newTotal,
                'reason' => $validated['reason'] ?? null,
                'changed_by' => Auth::id(),
                'changed_at' => now(),
            ]);

            $registration->update([
                'package_id' => $newPackage->id,
                'base_price' => $newBasePrice,
                'total_price' => $newTotal,
                'remaining_balance' => $remaining,
                'payment_status' => $paymentStatus,
            ]);

            ActivityLogger::log(
                action: 'switch_package',
                module: 'registrations',
                description: "Ganti paket transaksi {$registration->registration_no}: dari {$oldPackage->name} ke {$newPackage->name}. Tagihan berubah dari " . Format::rupiah($oldTotal) . ' menjadi ' . Format::rupiah($newTotal) . '.',
                subject: $registration,
                oldValues: ['package_id' => $oldPackage->id, 'total_price' => $oldTotal],
                newValues: ['package_id' => $newPackage->id, 'total_price' => $newTotal, 'reason' => $validated['reason'] ?? null]
            );
        });

        return redirect()->route('registrations.show', $registration)
            ->with('success', "Berhasil ganti paket ke {$newPackage->name}. Pembayaran yang sudah masuk tetap terbawa.");
    }

    public function attachPassport(Request $request, Registration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:existing,new'],
            'pilgrim_passport_id' => ['required_if:mode,existing', 'nullable', 'exists:pilgrim_passports,id'],
            'passport_number' => ['required_if:mode,new', 'nullable', 'string', 'max:40'],
            'passport_name' => ['nullable', 'string', 'max:150'],
            'issuing_office' => ['nullable', 'string', 'max:120'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $pilgrim = $registration->pilgrim;

        DB::transaction(function () use ($validated, $request, $registration, $pilgrim) {
            if ($validated['mode'] === 'existing') {
                $passport = $pilgrim->passports()->findOrFail($validated['pilgrim_passport_id']);
            } else {
                $pilgrim->passports()->update(['is_active' => false]);
                $photoPath = $request->hasFile('photo')
                    ? $request->file('photo')->store('passports', 'public')
                    : null;

                $passport = $pilgrim->passports()->create([
                    'passport_number' => strtoupper(trim($validated['passport_number'])),
                    'passport_name' => ! empty($validated['passport_name']) ? strtoupper(trim($validated['passport_name'])) : null,
                    'issuing_office' => $validated['issuing_office'] ?? null,
                    'issue_date' => $validated['issue_date'] ?? null,
                    'expiry_date' => $validated['expiry_date'] ?? null,
                    'is_active' => true,
                    'photo_path' => $photoPath,
                ]);
            }

            $oldPassportId = $registration->pilgrim_passport_id;
            $registration->update(['pilgrim_passport_id' => $passport->id]);

            ActivityLogger::log(
                action: 'update',
                module: 'registrations',
                description: "Menautkan paspor {$passport->passport_number} ke transaksi {$registration->registration_no} ({$pilgrim->full_name}).",
                subject: $registration,
                oldValues: ['pilgrim_passport_id' => $oldPassportId],
                newValues: ['pilgrim_passport_id' => $passport->id, 'passport_number' => $passport->passport_number]
            );
        });

        return redirect()->route('registrations.show', $registration)
            ->with('success', 'Paspor berhasil ditautkan ke transaksi ini dan otomatis siap di Manifest.');
    }

    public function saveHealthDeclaration(Request $request, Registration $registration): RedirectResponse
    {
        $questions = Registration::healthQuestions();
        $input = $request->input('health', []);
        $payload = [];

        foreach (array_keys($questions) as $key) {
            $row = $input[$key] ?? [];
            $ans = in_array($row['answer'] ?? '', ['ya', 'tidak'], true) ? $row['answer'] : null;
            $note = trim((string) ($row['note'] ?? ''));
            $payload[$key] = [
                'answer' => $ans,
                'note' => mb_substr($note, 0, 255),
            ];
        }

        $registration->update(['health_declaration' => $payload]);

        ActivityLogger::log(
            action: 'update',
            module: 'registrations',
            description: "Memperbarui Surat Pernyataan Kesehatan jemaah {$registration->pilgrim?->full_name} ({$registration->registration_no}).",
            subject: $registration
        );

        if ($request->boolean('and_print')) {
            return redirect()->route('print.registration', $registration);
        }

        return redirect()->route('registrations.show', $registration)
            ->with('success', 'Data Surat Pernyataan Kesehatan berhasil disimpan dan siap dicetak.');
    }

    public function updateRoomType(Request $request, Registration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'room_type' => ['required', 'in:quad,triple,double,quint'],
            'upgrade_fee' => ['nullable', 'string', 'max:30'],
        ]);

        $oldRoom = $registration->room_type;
        $newRoom = $validated['room_type'];
        $rawFee = preg_replace('/[^\d\-]/', '', (string) ($validated['upgrade_fee'] ?? '0'));
        $upgradeFee = (float) ($rawFee === '' || $rawFee === '-' ? 0 : $rawFee);

        $newAddon = max(0, (float) $registration->addon_total + $upgradeFee);
        $newTotal = max(0, (float) $registration->base_price + $newAddon - (float) $registration->discount_amount);
        $totalPaid = (float) $registration->total_paid;
        $newRemaining = max(0, $newTotal - $totalPaid);
        $newPayStatus = $newRemaining <= 0
            ? 'paid'
            : ($totalPaid > 0 ? 'partial' : 'unpaid');

        $registration->update([
            'room_type' => $newRoom,
            'addon_total' => $newAddon,
            'total_price' => $newTotal,
            'remaining_balance' => $newRemaining,
            'payment_status' => $newPayStatus,
        ]);

        $feeText = $upgradeFee != 0 ? ' (penyesuaian biaya upgrade: ' . \App\Support\Format::rupiah($upgradeFee) . ')' : '';
        ActivityLogger::log(
            action: 'update',
            module: 'registrations',
            description: "Mengubah tipe kamar {$registration->pilgrim?->full_name} ({$registration->registration_no}) dari " . strtoupper($oldRoom) . ' ke ' . strtoupper($newRoom) . $feeText . '.',
            subject: $registration,
            oldValues: ['room_type' => $oldRoom],
            newValues: ['room_type' => $newRoom, 'upgrade_fee' => $upgradeFee]
        );

        return redirect()->route('registrations.show', $registration)
            ->with('success', 'Tipe kamar berhasil diubah ke ' . strtoupper($newRoom) . $feeText . '.');
    }
}

