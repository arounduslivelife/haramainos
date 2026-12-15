<?php

namespace App\Http\Controllers;

use App\Models\EquipmentHandover;
use App\Models\EquipmentItem;
use App\Models\InventoryLedger;
use App\Models\Registration;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\JournalService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HandoverController extends Controller
{
    public function index(Request $request): View
    {
        $query = EquipmentHandover::with([
            'registration.pilgrim',
            'registration.package',
            'officer',
            'items.equipmentItem',
        ])->latest('handover_date');

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('handover_no', 'like', "%{$s}%")
                    ->orWhereHas('registration.pilgrim', fn ($pq) => $pq->where('full_name', 'like', "%{$s}%"))
                    ->orWhereHas('registration', fn ($rq) => $rq->where('registration_no', 'like', "%{$s}%"));
            });
        }

        $handovers = $query->paginate(15)->withQueryString();

        return view('handovers.index', compact('handovers'));
    }

    public function create(Request $request): View
    {
        $registrations = Registration::with(['pilgrim', 'package', 'equipments.equipmentItem'])
            ->where('equipment_status', '!=', 'completed')
            ->latest()
            ->get();

        $selectedRegistration = null;
        if ($request->filled('registration_id')) {
            $selectedRegistration = Registration::with(['pilgrim', 'package', 'equipments.equipmentItem'])
                ->find($request->integer('registration_id'));
        } elseif ($registrations->isNotEmpty()) {
            $selectedRegistration = $registrations->first();
        }

        return view('handovers.create', compact('registrations', 'selectedRegistration'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'registration_id' => ['required', 'exists:registrations,id'],
            'handover_date' => ['required', 'date'],
            'receiver_name' => ['nullable', 'string', 'max:150'],
            'photo' => ['required', 'image', 'max:6144'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0'],
        ], [
            'photo.required' => 'Foto bukti penyerahan perlengkapan wajib diunggah.',
        ]);

        $registration = Registration::with(['pilgrim', 'equipments.equipmentItem'])
            ->findOrFail($validated['registration_id']);

        $itemsToHandover = [];
        foreach ($validated['items'] as $regEqId => $qty) {
            $qtyInt = (int) $qty;
            if ($qtyInt <= 0) {
                continue;
            }
            $regEq = $registration->equipments->firstWhere('id', (int) $regEqId);
            if (! $regEq || ! $regEq->equipmentItem->isStocked() || $regEq->ownership !== 'company') {
                continue;
            }
            $remaining = $regEq->qty_required - $regEq->qty_handed_over;
            if ($qtyInt > $remaining) {
                return back()->withInput()->with('error', "Jumlah {$regEq->equipmentItem->name} melebihi sisa yang belum diambil ({$remaining}).");
            }
            $itemsToHandover[] = ['regEq' => $regEq, 'qty' => $qtyInt];
        }

        if (empty($itemsToHandover)) {
            return back()->withInput()->with('error', 'Pilih minimal 1 item perlengkapan yang diserahkan.');
        }

        $handover = DB::transaction(function () use ($validated, $request, $registration, $itemsToHandover) {
            $prefix = Setting::getValue('handover_prefix', 'ST') . '-' . date('Ym', strtotime($validated['handover_date'])) . '-';
            $lastNo = EquipmentHandover::where('handover_no', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->value('handover_no');
            $nextSeq = $lastNo ? ((int) substr($lastNo, -4) + 1) : 1;
            $handoverNo = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $photoPath = $request->file('photo')->store('handovers', 'public');

            $handover = EquipmentHandover::create([
                'handover_no' => $handoverNo,
                'registration_id' => $registration->id,
                'handover_date' => $validated['handover_date'],
                'handed_by' => Auth::id(),
                'receiver_name' => $validated['receiver_name'] ?: $registration->pilgrim->full_name,
                'photo_path' => $photoPath,
                'notes' => $validated['notes'] ?? null,
            ]);

            $totalHppJournal = 0.0;
            $itemSummary = [];

            foreach ($itemsToHandover as $row) {
                $regEq = $row['regEq'];
                $qty = $row['qty'];
                /** @var EquipmentItem $eqItem */
                $eqItem = EquipmentItem::lockForUpdate()->findOrFail($regEq->equipment_item_id);

                $unitHpp = (float) ($eqItem->avg_hpp > 0 ? $eqItem->avg_hpp : $regEq->unit_hpp);
                $lineTotalHpp = round($qty * $unitHpp, 2);
                $totalHppJournal += $lineTotalHpp;

                $handover->items()->create([
                    'registration_equipment_id' => $regEq->id,
                    'equipment_item_id' => $eqItem->id,
                    'qty' => $qty,
                    'unit_hpp_snapshot' => $unitHpp,
                ]);

                $regEq->increment('qty_handed_over', $qty);
                if ($unitHpp > 0) {
                    $regEq->update(['unit_hpp' => $unitHpp]);
                }

                // Deduct warehouse stock & record Inventory Ledger (OUT)
                $eqItem->decrement('stock_qty', $qty);
                $eqItem->refresh();

                InventoryLedger::create([
                    'ledger_date' => date('Y-m-d', strtotime($validated['handover_date'])),
                    'equipment_item_id' => $eqItem->id,
                    'reference_no' => $handoverNo,
                    'reference_type' => EquipmentHandover::class,
                    'reference_id' => $handover->id,
                    'inventory_in' => 0,
                    'inventory_out' => $qty,
                    'balance_after' => (int) $eqItem->stock_qty,
                    'unit_cost' => $unitHpp,
                    'total_cost' => $lineTotalHpp,
                    'avg_hpp_after' => (float) $eqItem->avg_hpp,
                    'description' => "Serah Terima Jemaah — {$registration->pilgrim->full_name} ({$registration->registration_no})",
                    'created_by' => Auth::id(),
                ]);

                $itemSummary[] = "{$eqItem->name} ({$qty})";
            }

            // Recalculate registration equipment_status
            $registration->load('equipments.equipmentItem');
            $companyStocked = $registration->equipments->filter(
                fn ($e) => $e->equipmentItem->isStocked() && $e->ownership === 'company'
            );

            $allCompleted = $companyStocked->every(fn ($e) => $e->qty_handed_over >= $e->qty_required);
            $anyHanded = $companyStocked->contains(fn ($e) => $e->qty_handed_over > 0);

            $registration->update([
                'equipment_status' => $allCompleted ? 'completed' : ($anyHanded ? 'partial' : 'pending'),
            ]);

            // Auto journal for HPP if value > 0
            if ($totalHppJournal > 0) {
                JournalService::record(
                    entryDate: date('Y-m-d', strtotime($validated['handover_date'])),
                    description: "Serah terima perlengkapan {$handoverNo} - {$registration->pilgrim->full_name}",
                    lines: [
                        [
                            'coa_id' => JournalService::coaIdByCode('5101'),
                            'debit' => $totalHppJournal,
                            'credit' => 0,
                            'memo' => 'HPP Perlengkapan Jemaah',
                        ],
                        [
                            'coa_id' => JournalService::coaIdByCode('1301'),
                            'debit' => 0,
                            'credit' => $totalHppJournal,
                            'memo' => 'Pengurangan Persediaan Perlengkapan',
                        ],
                    ],
                    referenceType: EquipmentHandover::class,
                    referenceId: $handover->id
                );
            }

            ActivityLogger::log(
                action: 'handover',
                module: 'handovers',
                description: "Serah terima perlengkapan {$handoverNo} kepada {$registration->pilgrim->full_name}: " . implode(', ', $itemSummary) . ' (HPP: ' . Format::rupiah($totalHppJournal) . ').',
                subject: $handover,
                newValues: ['items' => $itemSummary, 'total_hpp' => $totalHppJournal, 'equipment_status' => $registration->equipment_status]
            );

            return $handover;
        });

        return redirect()->route('handovers.show', $handover)
            ->with('success', "Tiket serah terima {$handover->handover_no} berhasil dicatat!");
    }

    public function show(EquipmentHandover $handover): View
    {
        $handover->load([
            'registration.pilgrim',
            'registration.package',
            'officer',
            'items.equipmentItem',
        ]);

        return view('handovers.show', compact('handover'));
    }
}

