@extends('layouts.app')

@section('title', 'Faktur Pembelian')
@section('page_title', 'Faktur Pembelian Perlengkapan')

@section('header_actions')
    <a href="{{ route('purchases.create') }}" title="Buat Faktur Pembelian Baru"
       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
        <x-icon name="plus" class="w-5 h-5" />
    </a>
@endsection

@section('content')
<div class="space-y-4">
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2 flex-1">
            <select name="supplier_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <option value="">Semua Supplier</option>
                @foreach ($suppliers as $sup)
                    <option value="{{ $sup->id }}" @selected((string) request('supplier_id') === (string) $sup->id)>{{ $sup->name }}</option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. faktur, nota supplier, atau supplier..."
                   class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" title="Cari" class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center shrink-0">
                <x-icon name="search" class="w-4 h-4" />
            </button>
        </div>
        <div class="text-xs font-semibold text-slate-600">
            Total Pembelian: <span class="font-mono text-sm text-emerald-700">{{ \App\Support\Format::rupiah($totalAmount) }}</span>
        </div>
    </form>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">No. Faktur / Tanggal</th>
                    <th class="px-4 py-3">Supplier</th>
                    <th class="px-4 py-3 text-center">Jumlah Item</th>
                    <th class="px-4 py-3">Kas / Bank</th>
                    <th class="px-4 py-3 text-right">Grand Total</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($invoices as $inv)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <a href="{{ route('purchases.show', $inv) }}" class="font-mono font-bold text-emerald-700 hover:underline">{{ $inv->invoice_no }}</a>
                            <div class="text-xs text-slate-400">
                                {{ $inv->invoice_date->format('d M Y') }}
                                @if ($inv->supplier_invoice_no) • Nota: {{ $inv->supplier_invoice_no }} @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $inv->supplier->name }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $inv->items_count }} produk</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $inv->paymentMethod->name }}</td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ \App\Support\Format::rupiah($inv->total_amount) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('purchases.show', $inv) }}" title="Detail Faktur"
                               class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                                <x-icon name="eye" class="w-4 h-4" />
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada faktur pembelian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse ($invoices as $inv)
            <a href="{{ route('purchases.show', $inv) }}" class="block bg-white rounded-2xl border border-slate-200 p-4 space-y-2 shadow-xs">
                <div class="flex justify-between items-start gap-2">
                    <div>
                        <div class="font-mono text-xs font-bold text-emerald-700">{{ $inv->invoice_no }}</div>
                        <div class="font-bold text-slate-900">{{ $inv->supplier->name }}</div>
                        <div class="text-xs text-slate-400">{{ $inv->invoice_date->format('d M Y') }} • {{ $inv->items_count }} produk</div>
                    </div>
                    <div class="font-mono font-bold text-slate-900 text-sm">{{ \App\Support\Format::rupiah($inv->total_amount) }}</div>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">Belum ada faktur pembelian.</div>
        @endforelse
    </div>

    <div>{{ $invoices->links() }}</div>
</div>
@endsection
