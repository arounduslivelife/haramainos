@extends('layouts.app')

@section('title', 'Registrasi Jemaah')
@section('page_title', 'Registrasi Jemaah')

@section('header_actions')
    <a href="{{ route('registrations.create') }}" title="Pendaftaran Jemaah Baru"
       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
        <x-icon name="plus" class="w-5 h-5" />
    </a>
@endsection

@section('content')
@php
    $payBadge = [
        'unpaid' => ['Belum Bayar', 'bg-rose-50 text-rose-700'],
        'dp' => ['DP', 'bg-amber-50 text-amber-700'],
        'partial' => ['Cicilan', 'bg-sky-50 text-sky-700'],
        'paid' => ['Lunas', 'bg-emerald-50 text-emerald-700'],
    ];
    $eqBadge = [
        'pending' => ['Belum Diambil', 'bg-rose-50 text-rose-700'],
        'partial' => ['Sebagian', 'bg-amber-50 text-amber-700'],
        'completed' => ['Lengkap', 'bg-emerald-50 text-emerald-700'],
    ];
@endphp

<div class="space-y-4">
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. reg / nama / NIK / KK..."
               class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm">

        <select name="package_id" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Paket</option>
            @foreach ($packages as $pkg)
                <option value="{{ $pkg->id }}" @selected((string) request('package_id') === (string) $pkg->id)>{{ $pkg->name }}</option>
            @endforeach
        </select>

        <select name="payment_status" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Status Bayar</option>
            <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Belum Bayar</option>
            <option value="dp" @selected(request('payment_status') === 'dp')>DP</option>
            <option value="partial" @selected(request('payment_status') === 'partial')>Cicilan</option>
            <option value="paid" @selected(request('payment_status') === 'paid')>Lunas</option>
        </select>

        <select name="equipment_status" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Perlengkapan</option>
            <option value="pending" @selected(request('equipment_status') === 'pending')>Belum Diambil</option>
            <option value="partial" @selected(request('equipment_status') === 'partial')>Sebagian</option>
            <option value="completed" @selected(request('equipment_status') === 'completed')>Lengkap</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" title="Filter" class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                <x-icon name="filter" class="w-4 h-4" />
            </button>
            <a href="{{ route('registrations.index') }}" title="Reset Filter" class="w-10 h-10 rounded-xl border border-slate-300 text-slate-600 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                <x-icon name="rotate-ccw" class="w-4 h-4" />
            </a>
        </div>
    </form>

    {{-- Jemaah Belum Pilih Paket (Tabungan Umroh) --}}
    @if ($unassignedPilgrims->isNotEmpty())
        <div class="bg-white rounded-2xl border border-indigo-200 p-4 sm:p-5 space-y-3 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">Jemaah Belum Pilih Paket (Tabungan)</h2>
                    <p class="text-xs text-slate-500">Klik <strong>Pilih Paket</strong> untuk mendaftarkan jemaah ke jadwal keberangkatan &amp; otomatis memakai saldo tabungannya.</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold shrink-0">{{ $unassignedPilgrims->count() }} orang</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5">
                @foreach ($unassignedPilgrims as $up)
                    <div class="p-3 rounded-xl border border-indigo-100 bg-indigo-50/40 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('pilgrims.show', $up) }}" class="font-bold text-sm text-slate-900 hover:text-indigo-700 truncate block">{{ $up->full_name }}</a>
                            <div class="font-mono text-[11px] text-slate-500">NIK: {{ $up->nik }}</div>
                            <div class="text-xs font-mono font-bold text-indigo-700 mt-0.5">
                                Tabungan: {{ \App\Support\Format::rupiah($up->savings_balance) }}
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="{{ route('payments.create', ['pilgrim_id' => $up->id]) }}" title="Setor Tabungan via Kwitansi"
                               class="w-8 h-8 rounded-lg border border-indigo-200 bg-white text-indigo-700 inline-flex items-center justify-center hover:bg-indigo-100 shrink-0">
                                <x-icon name="wallet" class="w-4 h-4" />
                            </a>
                            <a href="{{ route('registrations.create', ['pilgrim_id' => $up->id]) }}"
                               class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 whitespace-nowrap">
                                Pilih Paket
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Desktop Table --}}
    <div class="hidden lg:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">No. Reg / Jemaah</th>
                    <th class="px-4 py-3">Paket &amp; Kamar</th>
                    <th class="px-4 py-3 text-right">Total Tagihan</th>
                    <th class="px-4 py-3 text-right">Sisa Bayar</th>
                    <th class="px-4 py-3">Status Bayar</th>
                    <th class="px-4 py-3">Perlengkapan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($registrations as $reg)
                    @php
                        [$pLabel, $pCls] = $payBadge[$reg->payment_status] ?? [$reg->payment_status, 'bg-slate-100 text-slate-700'];
                        [$eLabel, $eCls] = $eqBadge[$reg->equipment_status] ?? [$reg->equipment_status, 'bg-slate-100 text-slate-700'];
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <div class="font-mono text-xs text-slate-400">{{ $reg->registration_no }}</div>
                            <a href="{{ route('registrations.show', $reg) }}" class="font-bold text-slate-900 hover:text-emerald-700">{{ $reg->pilgrim->full_name }}</a>
                            <div class="text-xs text-slate-400 font-mono">NIK: {{ $reg->pilgrim->nik }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">{{ $reg->package->name }}</div>
                            <div class="text-xs text-slate-500 flex items-center gap-1.5 flex-wrap mt-0.5">
                                <span>Kamar: {{ $reg->room_type }}</span>
                                <span>•</span>
                                @if ($reg->passport)
                                    <span>Paspor: <strong class="font-mono text-slate-700">{{ $reg->passport->passport_number }}</strong></span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">Belum Ada Paspor</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900">{{ \App\Support\Format::rupiah($reg->total_price) }}</td>
                        <td class="px-4 py-3 text-right font-mono font-semibold {{ $reg->remaining_balance > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                            {{ \App\Support\Format::rupiah($reg->remaining_balance) }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $pCls }}">{{ $pLabel }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $eCls }}">{{ $eLabel }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('registrations.show', $reg) }}" title="Detail Transaksi"
                               class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                                <x-icon name="eye" class="w-4 h-4" />
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada transaksi pendaftaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile / Tablet Cards --}}
    <div class="lg:hidden space-y-3">
        @forelse ($registrations as $reg)
            @php
                [$pLabel, $pCls] = $payBadge[$reg->payment_status] ?? [$reg->payment_status, 'bg-slate-100 text-slate-700'];
                [$eLabel, $eCls] = $eqBadge[$reg->equipment_status] ?? [$reg->equipment_status, 'bg-slate-100 text-slate-700'];
            @endphp
            <a href="{{ route('registrations.show', $reg) }}" class="block bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-mono text-[11px] text-slate-400">{{ $reg->registration_no }}</div>
                        <div class="font-bold text-slate-900">{{ $reg->pilgrim->full_name }}</div>
                        <div class="text-xs text-slate-500">{{ $reg->package->name }}</div>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $pCls }}">{{ $pLabel }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $eCls }}">{{ $eLabel }}</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 text-xs">
                    <div>
                        <span class="text-slate-400">Total Tagihan</span>
                        <div class="font-bold text-slate-800">{{ \App\Support\Format::rupiah($reg->total_price) }}</div>
                    </div>
                    <div class="text-right">
                        <span class="text-slate-400">Sisa Bayar</span>
                        <div class="font-bold {{ $reg->remaining_balance > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ \App\Support\Format::rupiah($reg->remaining_balance) }}</div>
                    </div>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">Belum ada transaksi pendaftaran.</div>
        @endforelse
    </div>

    <div>{{ $registrations->links() }}</div>
</div>
@endsection

