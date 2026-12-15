@extends('layouts.app')

@section('title', 'Serah Terima Perlengkapan')
@section('page_title', 'Serah Terima Perlengkapan')

@section('header_actions')
    <a href="{{ route('handovers.create') }}" title="Buat Serah Terima Baru"
       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
        <x-icon name="plus" class="w-5 h-5" />
    </a>
@endsection

@section('content')
<div class="space-y-4">
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-3.5 flex flex-col sm:flex-row gap-2.5">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari no. tiket serah terima, nama jemaah, atau no. registrasi..."
               class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
        <div class="flex gap-2">
            <button type="submit" title="Cari" class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center shrink-0">
                <x-icon name="search" class="w-4 h-4" />
            </button>
            @if (request('search'))
                <a href="{{ route('handovers.index') }}" title="Reset" class="w-10 h-10 rounded-xl border border-slate-300 text-slate-600 inline-flex items-center justify-center shrink-0">
                    <x-icon name="rotate-ccw" class="w-4 h-4" />
                </a>
            @endif
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse ($handovers as $ho)
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs flex flex-col justify-between">
                <div>
                    <div class="aspect-video bg-slate-100 relative overflow-hidden">
                        <img src="{{ asset('storage/' . $ho->photo_path) }}" alt="Bukti {{ $ho->handover_no }}" class="w-full h-full object-cover">
                        <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-slate-900/75 text-white font-mono text-xs font-semibold">
                            {{ $ho->handover_no }}
                        </span>
                    </div>
                    <div class="p-4 space-y-2">
                        <div>
                            <div class="font-bold text-slate-900">{{ $ho->registration->pilgrim->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $ho->registration->package->name }} • {{ $ho->handover_date->format('d M Y H:i') }}</div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($ho->items as $hi)
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 text-xs font-medium">
                                    {{ $hi->equipmentItem->name }} ({{ $hi->qty }})
                                </span>
                            @endforeach
                        </div>
                        <div class="text-xs text-slate-400">Petugas: {{ $ho->officer?->name ?? '-' }} • Penerima: {{ $ho->receiver_name }}</div>
                    </div>
                </div>
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-1.5">
                    <a href="{{ route('handovers.show', $ho) }}" title="Lihat Detail"
                       class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-700 inline-flex items-center justify-center hover:bg-slate-100 shrink-0">
                        <x-icon name="eye" class="w-4 h-4" />
                    </a>
                    <a href="{{ route('print.handover', $ho) }}" target="_blank" title="Cetak Bukti Serah Terima PDF"
                       class="w-8 h-8 rounded-lg bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                        <x-icon name="printer" class="w-4 h-4" />
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                Belum ada catatan serah terima perlengkapan.
            </div>
        @endforelse
    </div>

    <div>{{ $handovers->links() }}</div>
</div>
@endsection

