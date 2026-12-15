<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\PaymentMethod;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use App\Services\JournalService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'all')->toString();

        $query = EquipmentItem::orderBy('item_type')->orderBy('code');
        if (in_array($tab, ['stocked', 'document', 'non_stocked'], true)) {
            $query->where('item_type', $tab);
        }

        $items = $query->get();
        $paymentMethods = PaymentMethod::with('coa')->where('is_active', true)->orderBy('name')->get();

        return view('master.equipment.index', compact('items', 'paymentMethods', 'tab'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:equipment_items,code'],
            'name' => ['required', 'string', 'max:150'],
            'item_type' => ['required', 'in:stocked,document,non_stocked'],
            'target_gender' => ['nullable', 'in:all,L,P'],
            'selling_price' => ['nullable', 'string'],
        ]);

        $item = EquipmentItem::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'item_type' => $validated['item_type'],
            'target_gender' => $validated['target_gender'] ?? 'all',
            'stock_qty' => 0,
            'avg_hpp' => 0,
            'selling_price' => Format::parseRupiah($validated['selling_price'] ?? 0),
            'is_active' => true,
        ]);

        ActivityLogger::log(
            action: 'create',
            module: 'equipment',
            description: "Menambah master equipment ({$item->item_type}): {$item->code} - {$item->name}.",
            subject: $item,
            newValues: $item->toArray()
        );

        return redirect()->route('equipment.index')->with('success', "Equipment {$item->name} berhasil ditambahkan.");
    }

    public function update(Request $request, EquipmentItem $equipment): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'target_gender' => ['nullable', 'in:all,L,P'],
            'selling_price' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $equipment->toArray();

        $equipment->update([
            'name' => $validated['name'],
            'target_gender' => $validated['target_gender'] ?? $equipment->target_gender,
            'selling_price' => Format::parseRupiah($validated['selling_price'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            action: 'update',
            module: 'equipment',
            description: "Memperbarui master equipment: {$equipment->code} - {$equipment->name}.",
            subject: $equipment,
            oldValues: $old,
            newValues: $equipment->toArray()
        );

        return redirect()->route('equipment.index')->with('success', "Equipment {$equipment->name} berhasil diperbarui.");
    }

    public function purchaseStock(Request $request, EquipmentItem $equipment): RedirectResponse
    {
        if (! $equipment->isStocked()) {
            return back()->with('error', 'Equipment non-stok tidak memiliki pencatatan stok gudang.');
        }

        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['required', 'string'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'movement_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $qty = (int) $validated['qty'];
        $unitCost = Format::parseRupiah($validated['unit_cost']);

        if ($unitCost <= 0) {
            return back()->with('error', 'Harga beli satuan harus lebih dari Rp 0.');
        }

        $paymentMethod = PaymentMethod::with('coa')->findOrFail($validated['payment_method_id']);

        DB::transaction(function () use ($equipment, $qty, $unitCost, $paymentMethod, $validated) {
            $oldQty = (int) $equipment->stock_qty;
            $oldAvg = (float) $equipment->avg_hpp;
            $totalCost = round($qty * $unitCost, 2);

            $newQty = $oldQty + $qty;
            $newAvg = $newQty > 0
                ? round((($oldQty * $oldAvg) + $totalCost) / $newQty, 2)
                : $unitCost;

            $equipment->update([
                'stock_qty' => $newQty,
                'avg_hpp' => $newAvg,
            ]);

            $movement = StockMovement::create([
                'equipment_item_id' => $equipment->id,
                'movement_type' => 'purchase_in',
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'avg_hpp_after' => $newAvg,
                'payment_method_id' => $paymentMethod->id,
                'movement_date' => $validated['movement_date'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            JournalService::record(
                entryDate: $validated['movement_date'],
                description: "Pembelian stok {$equipment->name} ({$qty} pcs @ " . Format::rupiah($unitCost) . ')',
                lines: [
                    [
                        'coa_id' => JournalService::coaIdByCode('1301'),
                        'debit' => $totalCost,
                        'credit' => 0,
                        'memo' => "Persediaan {$equipment->name}",
                    ],
                    [
                        'coa_id' => $paymentMethod->coa_id,
                        'debit' => 0,
                        'credit' => $totalCost,
                        'memo' => "Pembayaran via {$paymentMethod->name}",
                    ],
                ],
                referenceType: StockMovement::class,
                referenceId: $movement->id
            );

            ActivityLogger::log(
                action: 'purchase_stock',
                module: 'equipment',
                description: "Pembelian stok {$equipment->name} sebanyak {$qty} pcs @ " . Format::rupiah($unitCost) . ' (HPP rata-rata baru: ' . Format::rupiah($newAvg) . ').',
                subject: $movement,
                oldValues: ['stock_qty' => $oldQty, 'avg_hpp' => $oldAvg],
                newValues: ['stock_qty' => $newQty, 'avg_hpp' => $newAvg, 'total_cost' => $totalCost]
            );
        });

        return redirect()->route('equipment.index')->with('success', "Stok {$equipment->name} berhasil ditambah (+{$qty}) dan HPP rata-rata diperbarui.");
    }

    public function show(EquipmentItem $equipment): View
    {
        $ledgers = $equipment->inventoryLedgers()
            ->with('creator')
            ->latest('ledger_date')
            ->latest('id')
            ->paginate(20);

        return view('master.equipment.show', compact('equipment', 'ledgers'));
    }
}

