<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\InventoryLedger;
use App\Models\PaymentMethod;
use App\Models\PurchaseInvoice;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use App\Services\JournalService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $query = PurchaseInvoice::with(['supplier', 'paymentMethod', 'creator'])
            ->withCount('items')
            ->latest('invoice_date')
            ->latest('id');

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('invoice_no', 'like', "%{$s}%")
                    ->orWhere('supplier_invoice_no', 'like', "%{$s}%")
                    ->orWhere('notes', 'like', "%{$s}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$s}%"));
            });
        }

        $invoices = $query->paginate(15)->withQueryString();
        $totalAmount = (clone $query)->sum('total_amount');
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        return view('purchases.index', compact('invoices', 'totalAmount', 'suppliers'));
    }

    public function create(): View
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $stockedItems = EquipmentItem::where('item_type', 'stocked')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
        $paymentMethods = PaymentMethod::with('coa')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $itemsJson = $stockedItems->map(fn ($i) => [
            'id' => $i->id,
            'code' => $i->code,
            'name' => $i->name,
            'stock_qty' => (int) $i->stock_qty,
            'avg_hpp' => (float) $i->avg_hpp,
        ])->values();

        return view('purchases.create', compact('suppliers', 'stockedItems', 'paymentMethods', 'itemsJson'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'new_supplier_name' => ['nullable', 'string', 'max:150'],
            'new_supplier_phone' => ['nullable', 'string', 'max:30'],
            'supplier_invoice_no' => ['nullable', 'string', 'max:80'],
            'invoice_date' => ['required', 'date'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'proof_photo' => ['nullable', 'image', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.equipment_item_id' => ['required', 'exists:equipment_items,id'],
            'rows.*.qty' => ['required', 'integer', 'min:1'],
            'rows.*.unit_cost' => ['required', 'string'],
        ]);

        if (empty($validated['supplier_id']) && empty(trim((string) ($validated['new_supplier_name'] ?? '')))) {
            return back()->withInput()->with('error', 'Silakan pilih Supplier atau isi nama Supplier baru.');
        }

        $parsedRows = [];
        $grandTotal = 0.0;

        foreach ($validated['rows'] as $row) {
            $qty = (int) $row['qty'];
            $unitCost = Format::parseRupiah($row['unit_cost']);
            if ($qty <= 0 || $unitCost <= 0) {
                return back()->withInput()->with('error', 'Qty dan Harga Beli Satuan setiap baris barang harus lebih dari 0.');
            }
            $subtotal = round($qty * $unitCost, 2);
            $grandTotal += $subtotal;
            $parsedRows[] = [
                'equipment_item_id' => (int) $row['equipment_item_id'],
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'subtotal' => $subtotal,
            ];
        }

        $paymentMethod = PaymentMethod::with('coa')->findOrFail($validated['payment_method_id']);

        $invoice = DB::transaction(function () use ($validated, $request, $parsedRows, $grandTotal, $paymentMethod) {
            // 1. Resolve or quick-create Supplier
            if (! empty($validated['supplier_id'])) {
                $supplier = Supplier::findOrFail($validated['supplier_id']);
            } else {
                $supplier = Supplier::create([
                    'name' => trim($validated['new_supplier_name']),
                    'phone' => $validated['new_supplier_phone'] ?? null,
                    'is_active' => true,
                ]);
            }

            // 2. Generate Invoice No (PB-YYYYMM-0001)
            $prefix = Setting::getValue('purchase_prefix', 'PB') . '-' . date('Ym', strtotime($validated['invoice_date'])) . '-';
            $lastNo = PurchaseInvoice::where('invoice_no', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->value('invoice_no');
            $nextSeq = $lastNo ? ((int) substr($lastNo, -4) + 1) : 1;
            $invoiceNo = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $proofPath = $request->hasFile('proof_photo')
                ? $request->file('proof_photo')->store('purchases', 'public')
                : null;

            // 3. Create Header Invoice
            $invoice = PurchaseInvoice::create([
                'invoice_no' => $invoiceNo,
                'supplier_invoice_no' => $validated['supplier_invoice_no'] ?? null,
                'supplier_id' => $supplier->id,
                'invoice_date' => $validated['invoice_date'],
                'payment_method_id' => $paymentMethod->id,
                'total_amount' => $grandTotal,
                'payment_status' => 'paid',
                'proof_photo_path' => $proofPath,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // 4. Process each item: update Moving Average HPP + stock + InventoryLedger (IN)
            $itemSummaries = [];
            foreach ($parsedRows as $row) {
                $equipment = EquipmentItem::lockForUpdate()->findOrFail($row['equipment_item_id']);
                if (! $equipment->isStocked()) {
                    continue;
                }

                $oldQty = (int) $equipment->stock_qty;
                $oldAvg = (float) $equipment->avg_hpp;
                $newQty = $oldQty + $row['qty'];
                $newAvg = $newQty > 0
                    ? round((($oldQty * $oldAvg) + $row['subtotal']) / $newQty, 2)
                    : $row['unit_cost'];

                $equipment->update([
                    'stock_qty' => $newQty,
                    'avg_hpp' => $newAvg,
                ]);

                $invoice->items()->create([
                    'equipment_item_id' => $equipment->id,
                    'qty' => $row['qty'],
                    'unit_cost' => $row['unit_cost'],
                    'subtotal' => $row['subtotal'],
                    'avg_hpp_after' => $newAvg,
                ]);

                InventoryLedger::create([
                    'ledger_date' => $validated['invoice_date'],
                    'equipment_item_id' => $equipment->id,
                    'reference_no' => $invoiceNo,
                    'reference_type' => PurchaseInvoice::class,
                    'reference_id' => $invoice->id,
                    'inventory_in' => $row['qty'],
                    'inventory_out' => 0,
                    'balance_after' => $newQty,
                    'unit_cost' => $row['unit_cost'],
                    'total_cost' => $row['subtotal'],
                    'avg_hpp_after' => $newAvg,
                    'description' => "Pembelian dari {$supplier->name}" . ($validated['supplier_invoice_no'] ? " (Nota: {$validated['supplier_invoice_no']})" : ''),
                    'created_by' => Auth::id(),
                ]);

                $itemSummaries[] = "{$equipment->name} ({$row['qty']} pcs)";
            }

            // 5. Create 1 Combined Journal Entry
            JournalService::record(
                entryDate: $validated['invoice_date'],
                description: "Faktur Pembelian {$invoiceNo} — {$supplier->name} (" . count($parsedRows) . ' item)',
                lines: [
                    [
                        'coa_id' => JournalService::coaIdByCode('1301'),
                        'debit' => $grandTotal,
                        'credit' => 0,
                        'memo' => "Persediaan Perlengkapan ({$invoiceNo})",
                    ],
                    [
                        'coa_id' => $paymentMethod->coa_id,
                        'debit' => 0,
                        'credit' => $grandTotal,
                        'memo' => "Pembayaran ke {$supplier->name} via {$paymentMethod->name}",
                    ],
                ],
                referenceType: PurchaseInvoice::class,
                referenceId: $invoice->id
            );

            ActivityLogger::log(
                action: 'purchase_invoice',
                module: 'purchases',
                description: "Membuat Faktur Pembelian {$invoiceNo} ke {$supplier->name} senilai " . Format::rupiah($grandTotal) . ': ' . implode(', ', $itemSummaries) . '.',
                subject: $invoice,
                newValues: ['invoice_no' => $invoiceNo, 'supplier' => $supplier->name, 'total_amount' => $grandTotal, 'items' => $itemSummaries]
            );

            return $invoice;
        });

        return redirect()->route('purchases.show', $invoice)
            ->with('success', "Faktur Pembelian {$invoice->invoice_no} berhasil disimpan! Stok, Inventori In, HPP Rata-rata, dan Jurnal sudah otomatis terupdate.");
    }

    public function show(PurchaseInvoice $purchase): View
    {
        $purchase->load(['supplier', 'paymentMethod', 'creator', 'items.equipmentItem']);

        return view('purchases.show', compact('purchase'));
    }
}
