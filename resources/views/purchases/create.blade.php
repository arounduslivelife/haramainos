@extends('layouts.app')

@section('title', 'Buat Faktur Pembelian')
@section('page_title', 'Buat Faktur Pembelian Baru')

@section('header_actions')
    <a href="{{ route('purchases.index') }}" title="Kembali ke Daftar Faktur"
       class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
        <x-icon name="arrow-left" class="w-4 h-4" />
    </a>
@endsection

@section('content')
<form method="POST" action="{{ route('purchases.store') }}" enctype="multipart/form-data"
      class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start"
      x-data="{
        catalog: @js($itemsJson),
        supplierMode: '{{ $suppliers->isNotEmpty() ? 'existing' : 'new' }}',
        rows: [
            { equipment_item_id: '{{ $stockedItems->first()?->id ?? '' }}', qty: 10, unit_cost: '' }
        ],
        addRow() {
            this.rows.push({ equipment_item_id: '{{ $stockedItems->first()?->id ?? '' }}', qty: 1, unit_cost: '' });
        },
        removeRow(idx) {
            if (this.rows.length > 1) this.rows.splice(idx, 1);
        },
        parseNum(val) {
            return Number(String(val || '0').replace(/\D/g, '') || 0);
        },
        rowSubtotal(row) {
            return Math.max(0, Number(row.qty || 0) * this.parseNum(row.unit_cost));
        },
        get grandTotal() {
            return this.rows.reduce((sum, r) => sum + this.rowSubtotal(r), 0);
        },
        formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }
      }">
    @csrf

    <div class="xl:col-span-2 space-y-6">

    {{-- Header Faktur --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <h2 class="font-bold text-slate-900">1. Informasi Faktur &amp; Supplier</h2>
            <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                <button type="button" @click="supplierMode = 'existing'"
                        class="px-3 py-1.5 rounded-lg transition"
                        :class="supplierMode === 'existing' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600'">
                    Pilih Supplier
                </button>
                <button type="button" @click="supplierMode = 'new'"
                        class="px-3 py-1.5 rounded-lg transition"
                        :class="supplierMode === 'new' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600'">
                    + Supplier Baru
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div x-show="supplierMode === 'existing'" class="sm:col-span-2 lg:col-span-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier *</label>
                <select name="supplier_id" :disabled="supplierMode !== 'existing'" :required="supplierMode === 'existing'"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">-- Pilih Supplier --</option>
                    @foreach ($suppliers as $sup)
                        <option value="{{ $sup->id }}" @selected((string) old('supplier_id') === (string) $sup->id)>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>

            <div x-show="supplierMode === 'new'" x-cloak class="sm:col-span-2 lg:col-span-1 grid grid-cols-1 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Supplier Baru *</label>
                    <input type="text" name="new_supplier_name" :disabled="supplierMode !== 'new'" :required="supplierMode === 'new'"
                           placeholder="Contoh: Toko Koper Jaya" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP Supplier (opsional)</label>
                    <input type="text" name="new_supplier_phone" :disabled="supplierMode !== 'new'"
                           placeholder="0812xxxx" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Faktur *</label>
                <input type="date" name="invoice_date" value="{{ old('invoice_date', date('Y-m-d')) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Nota Supplier <span class="font-normal text-slate-400">(opsional)</span></label>
                <input type="text" name="supplier_invoice_no" value="{{ old('supplier_invoice_no') }}" placeholder="INV-TOKO-001"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Dibayar dari Kas / Bank *</label>
                <select name="payment_method_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    @foreach ($paymentMethods as $pm)
                        <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Nota / Faktur <span class="font-normal text-slate-400">(opsional)</span></label>
                <input type="file" name="proof_photo" accept="image/*" capture="environment" class="text-xs text-slate-600 py-1.5">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Keterangan pembelian..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
    </div>

    {{-- Multi-Item Product Lines --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-slate-900">2. Daftar Produk dalam Faktur</h2>
                <p class="text-xs text-slate-500">Anda dapat menambahkan banyak produk perlengkapan dalam 1 faktur pembelian ini.</p>
            </div>
            <button type="button" @click="addRow()" title="Tambah Baris Barang"
                    class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                <x-icon name="plus" class="w-4 h-4" />
            </button>
        </div>

        <div class="space-y-3">
            <template x-for="(row, idx) in rows" :key="idx">
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-5">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Produk Perlengkapan *</label>
                        <select :name="'rows[' + idx + '][equipment_item_id]'" x-model="row.equipment_item_id" required
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                            @foreach ($stockedItems as $item)
                                <option value="{{ $item->id }}">{{ $item->code }} — {{ $item->name }} (Stok: {{ $item->stock_qty }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Qty (pcs) *</label>
                        <input type="number" :name="'rows[' + idx + '][qty]'" x-model="row.qty" min="1" required
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-center bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Harga Satuan (Rp) *</label>
                        <input type="text" :name="'rows[' + idx + '][unit_cost]'" x-model="row.unit_cost"
                               inputmode="numeric" required placeholder="300.000"
                               @input="row.unit_cost = window.formatRupiahInput($event.target.value)"
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm font-mono font-bold bg-white">
                    </div>
                    <div class="md:col-span-2 text-left md:text-right">
                        <div class="text-[11px] text-slate-400">Subtotal</div>
                        <div class="font-mono font-bold text-slate-900 py-2" x-text="formatRp(rowSubtotal(row))"></div>
                    </div>
                    <div class="md:col-span-1 flex justify-end">
                        <button type="button" @click="removeRow(idx)" x-show="rows.length > 1" title="Hapus Baris"
                                class="w-8 h-8 rounded-lg text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center shrink-0">
                            <x-icon name="trash" class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    </div> {{-- /KOLOM KIRI --}}

    {{-- KOLOM KANAN STICKY: Ringkasan Faktur --}}
    <div class="xl:col-span-1 xl:sticky xl:top-20">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <h2 class="font-bold text-slate-900 border-b border-slate-100 pb-3">Ringkasan Faktur</h2>
            <div class="space-y-2 text-xs text-slate-600">
                <div class="flex justify-between">
                    <span>Jumlah Baris Produk</span>
                    <strong class="text-slate-900" x-text="rows.length + ' item'"></strong>
                </div>
                <div class="flex justify-between">
                    <span>Total Qty Masuk</span>
                    <strong class="text-emerald-700" x-text="'+' + rows.reduce((s, r) => s + Number(r.qty || 0), 0) + ' pcs'"></strong>
                </div>
            </div>
            <div class="p-4 rounded-xl bg-slate-900 text-white space-y-1">
                <div class="text-[10px] uppercase text-slate-400">Grand Total Faktur</div>
                <div class="font-mono font-bold text-2xl text-emerald-400" x-text="formatRp(grandTotal)"></div>
                <div class="text-[11px] text-slate-400 pt-1">Otomatis masuk Inventory In, update HPP Rata-rata, &amp; 1 Jurnal Gabungan.</div>
            </div>
            <div class="space-y-2 pt-1">
                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                    Simpan Faktur Pembelian
                </button>
                <a href="{{ route('purchases.index') }}" class="block w-full text-center py-2.5 px-4 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>
@endsection

