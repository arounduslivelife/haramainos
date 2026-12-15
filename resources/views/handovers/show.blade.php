@extends('layouts.app')

@section('title', 'Tiket Serah Terima — ' . $handover->handover_no)
@section('page_title', 'Bukti Serah Terima: ' . $handover->handover_no)

@section('header_actions')
    <div class="flex items-center gap-1.5">
        <a href="{{ route('print.handover', $handover) }}" target="_blank" title="Cetak Bukti Serah Terima PDF"
           class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
            <x-icon name="printer" class="w-4 h-4" />
        </a>
        <a href="{{ route('registrations.show', $handover->registration) }}" title="Lihat Detail Transaksi"
           class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
            <x-icon name="eye" class="w-4 h-4" />
        </a>
        <a href="{{ route('handovers.index') }}" title="Kembali"
           class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
            <x-icon name="arrow-left" class="w-4 h-4" />
        </a>
    </div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <h2 class="font-bold text-slate-900">Detail Penyerahan</h2>
        <dl class="text-sm space-y-2">
            <div class="flex justify-between"><dt class="text-slate-500">No. Tiket</dt><dd class="font-mono font-bold">{{ $handover->handover_no }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Tanggal &amp; Jam</dt><dd>{{ $handover->handover_date->format('d M Y H:i') }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Jemaah</dt><dd class="font-semibold">{{ $handover->registration->pilgrim->full_name }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Paket</dt><dd>{{ $handover->registration->package->name }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Penerima</dt><dd>{{ $handover->receiver_name }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Petugas Menyerahkan</dt><dd>{{ $handover->officer?->name ?? '-' }}</dd></div>
            @if ($handover->notes)
                <div class="pt-2 border-t border-slate-100"><dt class="text-slate-500 text-xs">Catatan</dt><dd>{{ $handover->notes }}</dd></div>
            @endif
        </dl>

        <div class="pt-3 border-t border-slate-100">
            <h3 class="font-bold text-slate-900 text-sm mb-2">Daftar Barang yang Diserahkan</h3>
            <div class="space-y-2">
                @foreach ($handover->items as $item)
                    <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-800">{{ $item->equipmentItem->name }}</span>
                        <span class="font-bold text-emerald-700">{{ $item->qty }} pcs</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-3 shadow-xs">
        <h2 class="font-bold text-slate-900">Foto Bukti Penyerahan</h2>
        <img src="{{ asset('storage/' . $handover->photo_path) }}" alt="Foto Bukti" class="w-full rounded-xl border border-slate-200 object-contain max-h-[500px] bg-slate-50">
    </div>
</div>
@endsection

