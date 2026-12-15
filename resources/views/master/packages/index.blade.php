@extends('layouts.app')

@section('title', 'Paket Umroh & Haji')
@section('page_title', 'Master Paket Umroh & Haji')

@section('header_actions')
    <a href="{{ route('packages.create') }}" title="Buat Paket Baru"
       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
        <x-icon name="plus" class="w-5 h-5" />
    </a>
@endsection

@section('content')
<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse ($packages as $pkg)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-4 shadow-xs hover:border-emerald-300 transition">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-600">{{ $pkg->code }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $pkg->status === 'open' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $pkg->status === 'open' ? 'Buka Pendaftaran' : ucfirst($pkg->status) }}
                        </span>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base leading-snug">{{ $pkg->name }}</h3>
                    <div class="text-xs text-slate-500 space-y-1.5">
                        <div class="flex items-center gap-1.5">
                            <x-icon name="calendar" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            <span>Berangkat: <strong class="text-slate-700">{{ $pkg->departure_date->format('d M Y') }}</strong>
                                @if ($pkg->return_date) s/d {{ $pkg->return_date->format('d M Y') }} @endif
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-icon name="users" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            <span>Kamar Bawaan: <strong class="text-slate-700 uppercase">{{ $pkg->default_room_type }}</strong> • Kuota: <strong class="text-slate-700">{{ $pkg->registrations_count }} / {{ $pkg->quota }}</strong></span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <div>
                        <div class="text-[11px] text-slate-400">Harga Dasar</div>
                        <div class="text-lg font-bold text-emerald-700">{{ \App\Support\Format::rupiah($pkg->base_price) }}</div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('print.manifest.pdf', $pkg) }}" target="_blank" title="Cetak Manifest PDF"
                           class="w-9 h-9 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 transition shrink-0">
                            <x-icon name="printer" class="w-4 h-4" />
                        </a>
                        <a href="{{ route('print.manifest.csv', $pkg) }}" title="Export Manifest Excel/CSV"
                           class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 transition shrink-0">
                            <x-icon name="download" class="w-4 h-4" />
                        </a>
                        @if ($pkg->status === 'open')
                            <form method="POST" action="{{ route('packages.depart', $pkg) }}" onsubmit="return confirm('Tandai paket {{ $pkg->name }} sudah BERANGKAT dan akui pendapatan ke jurnal?')">
                                @csrf
                                <button type="submit" title="Tandai Berangkat & Akui Pendapatan"
                                        class="w-9 h-9 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 inline-flex items-center justify-center hover:bg-amber-100 transition shrink-0">
                                    <x-icon name="plane" class="w-4 h-4" />
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('packages.edit', $pkg) }}" title="Edit Paket"
                           class="w-9 h-9 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 transition shrink-0">
                            <x-icon name="pencil" class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-3">
                <div class="text-slate-500 text-sm">Belum ada paket Umroh/Haji yang dibuat.</div>
                <a href="{{ route('packages.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Buat Paket Pertama</span>
                </a>
            </div>
        @endforelse
    </div>

    <div>{{ $packages->links() }}</div>
</div>
@endsection
