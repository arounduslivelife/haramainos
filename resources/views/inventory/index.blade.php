@extends('layouts.app')

@section('title', 'Inventori & Mutasi Stok')
@section('page_title', 'Inventori & Mutasi Stok (In / Out)')

@section('header_actions')
    <a href="{{ route('purchases.create') }}" title="Buat Faktur Pembelian Baru"
       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shadow-xs shrink-0">
        <x-icon name="plus" class="w-5 h-5" />
    </a>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Ringkasan Inventori per Barang --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-slate-900">Ringkasan Stok Gudang</h2>
                <p class="text-xs text-slate-500">Posisi stok seluruh perlengkapan berstok beserta total masuk, keluar, dan nilai persediaan.</p>
            </div>
            <div class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-xs">
                Total Nilai Persediaan: <strong class="font-mono text-sm text-emerald-800">{{ \App\Support\Format::rupiah($totalInventoryValue) }}</strong>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3 text-right">Total In</th>
                        <th class="px-4 py-3 text-right">Total Out</th>
                        <th class="px-4 py-3 text-right">Stok Akhir</th>
                        <th class="px-4 py-3 text-right">HPP Rata-rata</th>
                        <th class="px-4 py-3 text-right">Nilai Persediaan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($summary as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <a href="{{ route('equipment.show', $row['item']) }}" class="font-bold text-slate-900 hover:text-emerald-700">{{ $row['item']->name }}</a>
                                <span class="font-mono text-xs text-slate-400 ml-1">({{ $row['item']->code }})</span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-emerald-700">+{{ number_format($row['total_in'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-rose-600">-{{ number_format($row['total_out'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold {{ $row['stock_qty'] <= 5 ? 'text-rose-600' : 'text-slate-900' }}">{{ number_format($row['stock_qty'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-mono text-slate-600">{{ \App\Support\Format::rupiah($row['avg_hpp']) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900">{{ \App\Support\Format::rupiah($row['stock_value']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Filter Tabel Mutasi Inventori --}}
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
        <select name="equipment_item_id" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Produk</option>
            @foreach ($stockedItems as $item)
                <option value="{{ $item->id }}" @selected((string) request('equipment_item_id') === (string) $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>

        <select name="direction" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Mutasi (In &amp; Out)</option>
            <option value="in" @selected(request('direction') === 'in')>Inventory In (Masuk) saja</option>
            <option value="out" @selected(request('direction') === 'out')>Inventory Out (Keluar) saja</option>
        </select>

        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. ref / keterangan..."
               class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm">

        <div class="flex gap-2">
            <button type="submit" title="Filter" class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center shrink-0">
                <x-icon name="filter" class="w-4 h-4" />
            </button>
            <a href="{{ route('inventory.index') }}" title="Reset" class="w-10 h-10 rounded-xl border border-slate-300 text-slate-600 inline-flex items-center justify-center shrink-0">
                <x-icon name="rotate-ccw" class="w-4 h-4" />
            </a>
        </div>
    </form>

    {{-- Tabel Inventori In / Out / Saldo --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">No. Referensi</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Keterangan</th>
                    <th class="px-4 py-3 text-right text-emerald-700">Inventory In</th>
                    <th class="px-4 py-3 text-right text-rose-600">Inventory Out</th>
                    <th class="px-4 py-3 text-right">Saldo</th>
                    <th class="px-4 py-3 text-right">HPP Rata-rata</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($ledgers as $lg)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-500">{{ $lg->ledger_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-mono text-xs font-bold">
                            @if ($lg->reference_type === \App\Models\PurchaseInvoice::class)
                                <a href="{{ route('purchases.show', $lg->reference_id) }}" class="text-emerald-700 hover:underline">{{ $lg->reference_no }}</a>
                            @elseif ($lg->reference_type === \App\Models\EquipmentHandover::class)
                                <a href="{{ route('handovers.show', $lg->reference_id) }}" class="text-sky-700 hover:underline">{{ $lg->reference_no }}</a>
                            @else
                                {{ $lg->reference_no ?? '-' }}
                            @endif
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $lg->equipmentItem->name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $lg->description }}</td>
                        <td class="px-4 py-3 text-right font-mono font-bold {{ $lg->inventory_in > 0 ? 'text-emerald-700 bg-emerald-50/40' : 'text-slate-300' }}">
                            {{ $lg->inventory_in > 0 ? '+' . number_format($lg->inventory_in, 0, ',', '.') : '0' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold {{ $lg->inventory_out > 0 ? 'text-rose-600 bg-rose-50/40' : 'text-slate-300' }}">
                            {{ $lg->inventory_out > 0 ? '-' . number_format($lg->inventory_out, 0, ',', '.') : '0' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ number_format($lg->balance_after, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">{{ \App\Support\Format::rupiah($lg->avg_hpp_after) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-slate-500">Belum ada riwayat mutasi inventori.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $ledgers->links() }}</div>
</div>
@endsection

