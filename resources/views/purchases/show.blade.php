@extends('layouts.app')

@section('title', 'Faktur Pembelian — ' . $purchase->invoice_no)
@section('page_title', 'Faktur Pembelian: ' . $purchase->invoice_no)

@section('header_actions')
    <a href="{{ route('purchases.index') }}" title="Kembali ke Daftar Faktur"
       class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
        <x-icon name="arrow-left" class="w-4 h-4" />
    </a>
@endsection

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-1 shadow-xs">
            <div class="text-xs uppercase font-semibold text-slate-400">Supplier</div>
            <div class="font-bold text-slate-900 text-lg">{{ $purchase->supplier->name }}</div>
            <div class="text-xs text-slate-500">{{ $purchase->supplier->phone ?? '-' }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-1 shadow-xs">
            <div class="text-xs uppercase font-semibold text-slate-400">Info Faktur</div>
            <div class="text-sm font-semibold text-slate-800">Tanggal: {{ $purchase->invoice_date->format('d M Y') }}</div>
            <div class="text-xs text-slate-500">Nota Supplier: {{ $purchase->supplier_invoice_no ?? '-' }} • Bayar: {{ $purchase->paymentMethod->name }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-1 shadow-xs">
            <div class="text-xs uppercase font-semibold text-slate-400">Grand Total Faktur</div>
            <div class="text-2xl font-bold font-mono text-emerald-700">{{ \App\Support\Format::rupiah($purchase->total_amount) }}</div>
            <div class="text-xs text-slate-400">Dicatat oleh {{ $purchase->creator?->name ?? '-' }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Nama Produk</th>
                    <th class="px-4 py-3 text-right">Qty (In)</th>
                    <th class="px-4 py-3 text-right">Harga Beli Satuan</th>
                    <th class="px-4 py-3 text-right">Subtotal</th>
                    <th class="px-4 py-3 text-right">HPP Rata-rata Baru</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($purchase->items as $item)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $item->equipmentItem->code }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $item->equipmentItem->name }}</td>
                        <td class="px-4 py-3 text-right font-bold text-emerald-700">+{{ number_format($item->qty, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono">{{ \App\Support\Format::rupiah($item->unit_cost) }}</td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ \App\Support\Format::rupiah($item->subtotal) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-slate-600">{{ \App\Support\Format::rupiah($item->avg_hpp_after) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($purchase->proof_photo_path)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2 shadow-xs">
            <h3 class="font-bold text-slate-900 text-sm">Foto Nota / Faktur Fisik</h3>
            <img src="{{ asset('storage/' . $purchase->proof_photo_path) }}" alt="Nota" class="max-h-96 rounded-xl border border-slate-200 object-contain">
        </div>
    @endif
</div>
@endsection

