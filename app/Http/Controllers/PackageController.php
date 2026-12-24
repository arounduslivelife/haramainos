<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\Package;
use App\Services\ActivityLogger;
use App\Services\JournalService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::withCount('registrations')
            ->orderByDesc('departure_date')
            ->paginate(15);

        return view('master.packages.index', compact('packages'));
    }

    public function create(): View
    {
        $stockedItems = EquipmentItem::where('item_type', 'stocked')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('master.packages.form', [
            'package' => new Package([
                'type' => 'umroh',
                'default_room_type' => 'quad',
                'quota' => 45,
                'status' => 'open',
            ]),
            'stockedItems' => $stockedItems,
            'selectedEquipments' => [],
            'selectedGenders' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:packages,code'],
            'name' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:umroh,haji'],
            'departure_date' => ['required', 'date'],
            'return_date' => ['nullable', 'date', 'after_or_equal:departure_date'],
            'quota' => ['required', 'integer', 'min:1'],
            'base_price' => ['required', 'string'],
            'default_room_type' => ['required', 'in:quad,triple,double'],
            'hotel_makkah' => ['nullable', 'string', 'max:150'],
            'hotel_madinah' => ['nullable', 'string', 'max:150'],
            'tour_leader_name' => ['nullable', 'string', 'max:120'],
            'tour_leader_phone' => ['nullable', 'string', 'max:40'],
            'muthawif_name' => ['nullable', 'string', 'max:120'],
            'muthawif_phone' => ['nullable', 'string', 'max:40'],
            'pic_phone' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'in:open,departed,completed'],
            'description' => ['nullable', 'string'],
            'banner' => ['nullable', 'image', 'max:5120'],
            'equipments' => ['nullable', 'array'],
            'equipment_qty' => ['nullable', 'array'],
        ]);

        $package = DB::transaction(function () use ($validated, $request) {
            $bannerPath = $request->hasFile('banner')
                ? $request->file('banner')->store('packages', 'public')
                : null;

            $package = Package::create([
                'code' => strtoupper(trim($validated['code'])),
                'name' => $validated['name'],
                'type' => $validated['type'],
                'departure_date' => $validated['departure_date'],
                'return_date' => $validated['return_date'] ?? null,
                'quota' => (int) $validated['quota'],
                'base_price' => Format::parseRupiah($validated['base_price']),
                'default_room_type' => $validated['default_room_type'],
                'hotel_makkah' => $validated['hotel_makkah'] ?? null,
                'hotel_madinah' => $validated['hotel_madinah'] ?? null,
                'tour_leader_name' => $validated['tour_leader_name'] ?? null,
                'tour_leader_phone' => $validated['tour_leader_phone'] ?? null,
                'muthawif_name' => $validated['muthawif_name'] ?? null,
                'muthawif_phone' => $validated['muthawif_phone'] ?? null,
                'pic_phone' => $validated['pic_phone'] ?? null,
                'status' => 'open',
                'description' => $validated['description'] ?? null,
                'banner_path' => $bannerPath,
            ]);

            $this->syncEquipments(
                $package,
                $request->input('equipments', []),
                $request->input('equipment_qty', []),
                $request->input('equipment_gender', [])
            );

            ActivityLogger::log(
                action: 'create',
                module: 'packages',
                description: "Membuat paket baru: {$package->code} - {$package->name} (Harga: " . Format::rupiah($package->base_price) . ').',
                subject: $package,
                newValues: $package->toArray()
            );

            return $package;
        });

        return redirect()->route('packages.index')->with('success', "Paket {$package->name} berhasil dibuat.");
    }

    public function edit(Package $package): View
    {
        $stockedItems = EquipmentItem::where('item_type', 'stocked')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $selectedEquipments = $package->equipments()
            ->pluck('default_qty', 'equipment_item_id')
            ->toArray();

        $selectedGenders = $package->equipments()
            ->pluck('target_gender', 'equipment_item_id')
            ->toArray();

        return view('master.packages.form', compact('package', 'stockedItems', 'selectedEquipments', 'selectedGenders'));
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:packages,code,' . $package->id],
            'name' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:umroh,haji'],
            'departure_date' => ['required', 'date'],
            'return_date' => ['nullable', 'date', 'after_or_equal:departure_date'],
            'quota' => ['required', 'integer', 'min:1'],
            'base_price' => ['required', 'string'],
            'default_room_type' => ['required', 'in:quad,triple,double'],
            'hotel_makkah' => ['nullable', 'string', 'max:150'],
            'hotel_madinah' => ['nullable', 'string', 'max:150'],
            'tour_leader_name' => ['nullable', 'string', 'max:120'],
            'tour_leader_phone' => ['nullable', 'string', 'max:40'],
            'muthawif_name' => ['nullable', 'string', 'max:120'],
            'muthawif_phone' => ['nullable', 'string', 'max:40'],
            'pic_phone' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'in:open,departed,completed'],
            'description' => ['nullable', 'string'],
            'banner' => ['nullable', 'image', 'max:5120'],
            'equipments' => ['nullable', 'array'],
            'equipment_qty' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($package, $validated, $request) {
            $old = $package->toArray();
            $bannerPath = $package->banner_path;
            if ($request->hasFile('banner')) {
                if ($bannerPath) {
                    Storage::disk('public')->delete($bannerPath);
                }
                $bannerPath = $request->file('banner')->store('packages', 'public');
            }

            $package->update([
                'code' => strtoupper(trim($validated['code'])),
                'name' => $validated['name'],
                'type' => $validated['type'],
                'departure_date' => $validated['departure_date'],
                'return_date' => $validated['return_date'] ?? null,
                'quota' => (int) $validated['quota'],
                'base_price' => Format::parseRupiah($validated['base_price']),
                'default_room_type' => $validated['default_room_type'],
                'hotel_makkah' => $validated['hotel_makkah'] ?? null,
                'hotel_madinah' => $validated['hotel_madinah'] ?? null,
                'tour_leader_name' => $validated['tour_leader_name'] ?? null,
                'tour_leader_phone' => $validated['tour_leader_phone'] ?? null,
                'muthawif_name' => $validated['muthawif_name'] ?? null,
                'muthawif_phone' => $validated['muthawif_phone'] ?? null,
                'pic_phone' => $validated['pic_phone'] ?? null,
                'status' => $validated['status'] ?? $package->status,
                'description' => $validated['description'] ?? null,
                'banner_path' => $bannerPath,
            ]);

            // Sinkronkan status registrasi jemaah mengikuti status paket
            if ($package->status === 'open') {
                $package->registrations()->where('status', 'departed')->update(['status' => 'active']);
            } elseif (in_array($package->status, ['departed', 'completed'], true)) {
                $package->registrations()->where('status', 'active')->update(['status' => 'departed']);
            }

            $this->syncEquipments(
                $package,
                $request->input('equipments', []),
                $request->input('equipment_qty', []),
                $request->input('equipment_gender', [])
            );

            ActivityLogger::log(
                action: 'update',
                module: 'packages',
                description: "Memperbarui paket: {$package->code} - {$package->name}.",
                subject: $package,
                oldValues: $old,
                newValues: $package->toArray()
            );
        });

        return redirect()->route('packages.index')->with('success', "Paket {$package->name} berhasil diperbarui.");
    }

    public function markDeparted(Package $package): RedirectResponse
    {
        if ($package->status !== 'open') {
            return back()->with('error', 'Paket ini sudah berstatus berangkat/selesai.');
        }

        $activeRegs = $package->registrations()->where('status', 'active')->get();

        DB::transaction(function () use ($package, $activeRegs) {
            $package->update(['status' => 'departed']);

            $totalPaidRecognized = 0.0;
            $totalAddonRecognized = 0.0;

            foreach ($activeRegs as $reg) {
                $reg->update(['status' => 'departed']);
                $paid = (float) $reg->total_paid;
                $addon = min($paid, (float) $reg->addon_total);
                $totalPaidRecognized += $paid;
                $totalAddonRecognized += $addon;
            }

            $baseRevenue = max(0, round($totalPaidRecognized - $totalAddonRecognized, 2));
            $addonRevenue = round($totalAddonRecognized, 2);
            $totalRecognized = round($baseRevenue + $addonRevenue, 2);

            if ($totalRecognized > 0) {
                $revCoaCode = $package->type === 'haji' ? '4102' : '4101';
                $lines = [
                    [
                        'coa_id' => JournalService::coaIdByCode('2101'),
                        'debit' => $totalRecognized,
                        'credit' => 0,
                        'memo' => "Pengakuan Uang Muka Jemaah Paket {$package->code}",
                    ],
                ];

                if ($baseRevenue > 0) {
                    $lines[] = [
                        'coa_id' => JournalService::coaIdByCode($revCoaCode),
                        'debit' => 0,
                        'credit' => $baseRevenue,
                        'memo' => "Pendapatan Paket {$package->name}",
                    ];
                }

                if ($addonRevenue > 0) {
                    $lines[] = [
                        'coa_id' => JournalService::coaIdByCode('4103'),
                        'debit' => 0,
                        'credit' => $addonRevenue,
                        'memo' => "Pendapatan Upgrade Kamar Paket {$package->name}",
                    ];
                }

                JournalService::record(
                    entryDate: now()->toDateString(),
                    description: "Pengakuan pendapatan keberangkatan paket {$package->code} - {$package->name} ({$activeRegs->count()} jemaah)",
                    lines: $lines,
                    referenceType: Package::class,
                    referenceId: $package->id
                );
            }

            ActivityLogger::log(
                action: 'depart_package',
                module: 'packages',
                description: "Menandai paket {$package->name} telah BERANGKAT ({$activeRegs->count()} jemaah) dan mengakui pendapatan sebesar " . Format::rupiah($totalRecognized) . '.',
                subject: $package,
                newValues: ['status' => 'departed', 'pilgrim_count' => $activeRegs->count(), 'recognized_revenue' => $totalRecognized]
            );
        });

        return redirect()->route('packages.index')
            ->with('success', "Paket {$package->name} ditandai BERANGKAT dan pendapatan telah diakui di jurnal.");
    }

    protected function syncEquipments(Package $package, array $selectedIds, array $qtys, array $genders = []): void
    {
        $package->equipments()->delete();

        $defaults = EquipmentItem::whereIn('id', $selectedIds)->pluck('target_gender', 'id');

        foreach ($selectedIds as $equipmentId) {
            $qty = max(1, (int) ($qtys[$equipmentId] ?? 1));
            $gender = $genders[$equipmentId] ?? ($defaults[$equipmentId] ?? 'all');
            if (! in_array($gender, ['all', 'L', 'P'], true)) {
                $gender = 'all';
            }

            $package->equipments()->create([
                'equipment_item_id' => (int) $equipmentId,
                'is_default_included' => true,
                'default_qty' => $qty,
                'target_gender' => $gender,
            ]);
        }
    }
}

