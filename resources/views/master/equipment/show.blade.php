@extends('layouts.app')

@section('title', 'Kartu Stok — ' . $equipment->name)
@section('page_title', 'Kartu Stok: ' . $equipment->name)

@section('header_actions')
    <div class="flex gap-2">
        <a href="{{ route('inventory.index', ['equipment_item_id' => $equipment->id]) }}" title="Lihat di Inventori"
           class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
            <x-icon name="boxes" class="w-4 h-4" />
        </a>
        <a href="{{ route('equipment.index') }}" title="Kembali"
           class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
            <x-icon name="arrow-left" class="w-4 h-4" />
        </a>
    </div>
@endsection

@section('content')
<div class="space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-400 uppercase font-semibold">Kode &amp; Nama</div>
            <div class="font-bold text-slate-900 mt-1">{{ $equipment->code }} — {{ $equipment->name }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-400 uppercase font-semibold">Stok Tersedia</div>
            <div class="font-bold text-2xl text-emerald-700 mt-1">{{ number_format($equipment->stock_qty, 0, ',', '.') }} pcs</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-400 uppercase font-semibold">HPP Rata-rata Saat Ini</div>
            <div class="font-bold text-2xl text-slate-900 mt-1">{{ \App\Support\Format::rupiah($equipment->avg_hpp) }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">No. Referensi</th>
                    <th class="px-4 py-3">Keterangan</th>
                    <th class="px-4 py-3 text-right text-emerald-700">Inventory In</th>
                    <th class="px-4 py-3 text-right text-rose-600">Inventory Out</th>
                    <th class="px-4 py-3 text-right">Saldo</th>
                    <th class="px-4 py-3 text-right">HPP Rata-rata</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($ledgers as $lg)
                    <tr>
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
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $lg->description }}</td>
                        <td class="px-4 py-3 text-right font-mono font-bold {{ $lg->inventory_in > 0 ? 'text-emerald-700' : 'text-slate-300' }}">
                            {{ $lg->inventory_in > 0 ? '+' . number_format($lg->inventory_in, 0, ',', '.') : '0' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold {{ $lg->inventory_out > 0 ? 'text-rose-600' : 'text-slate-300' }}">
                            {{ $lg->inventory_out > 0 ? '-' . number_format($lg->inventory_out, 0, ',', '.') : '0' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ number_format($lg->balance_after, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">{{ \App\Support\Format::rupiah($lg->avg_hpp_after) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada riwayat mutasi stok untuk produk ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $ledgers->links() }}</div>
</div>
@endsection
