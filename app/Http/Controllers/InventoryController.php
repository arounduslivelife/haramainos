<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\InventoryLedger;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        // Ringkasan Inventori per produk berstok
        $stockedItems = EquipmentItem::where('item_type', 'stocked')
            ->orderBy('code')
            ->get();

        $totalsByItem = InventoryLedger::selectRaw('equipment_item_id, SUM(inventory_in) as total_in, SUM(inventory_out) as total_out')
            ->groupBy('equipment_item_id')
            ->get()
            ->keyBy('equipment_item_id');

        $summary = $stockedItems->map(function (EquipmentItem $item) use ($totalsByItem) {
            $agg = $totalsByItem->get($item->id);
            $stockValue = round((int) $item->stock_qty * (float) $item->avg_hpp, 2);

            return [
                'item' => $item,
                'total_in' => (int) ($agg->total_in ?? 0),
                'total_out' => (int) ($agg->total_out ?? 0),
                'stock_qty' => (int) $item->stock_qty,
                'avg_hpp' => (float) $item->avg_hpp,
                'stock_value' => $stockValue,
            ];
        });

        $totalInventoryValue = $summary->sum('stock_value');

        // Tabel Mutasi Inventori (In / Out / Saldo)
        $query = InventoryLedger::with(['equipmentItem', 'creator'])
            ->latest('ledger_date')
            ->latest('id');

        if ($request->filled('equipment_item_id')) {
            $query->where('equipment_item_id', $request->integer('equipment_item_id'));
        }

        if ($request->string('direction')->toString() === 'in') {
            $query->where('inventory_in', '>', 0);
        } elseif ($request->string('direction')->toString() === 'out') {
            $query->where('inventory_out', '>', 0);
        }

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('reference_no', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%")
                    ->orWhereHas('equipmentItem', fn ($eq) => $eq->where('name', 'like', "%{$s}%"));
            });
        }

        $ledgers = $query->paginate(25)->withQueryString();

        return view('inventory.index', compact(
            'summary',
            'totalInventoryValue',
            'stockedItems',
            'ledgers'
        ));
    }
}

