@extends('layouts.app')

@section('title', 'Data Jemaah')
@section('page_title', 'Data Jemaah')

@section('header_actions')
    <a href="{{ route('pilgrims.create') }}" title="Tambah Jemaah Baru"
       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
        <x-icon name="user-plus" class="w-5 h-5" />
    </a>
@endsection

@section('content')
<div class="space-y-4">
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-3.5 flex flex-col sm:flex-row gap-2.5">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari nama jemaah, NIK, No. KK, atau No. HP..."
               class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
        <div class="flex gap-2">
            <button type="submit" title="Cari" class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                <x-icon name="search" class="w-4 h-4" />
            </button>
            @if (request('search'))
                <a href="{{ route('pilgrims.index') }}" title="Reset" class="w-10 h-10 rounded-xl border border-slate-300 text-slate-600 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                    <x-icon name="rotate-ccw" class="w-4 h-4" />
                </a>
            @endif
        </div>
    </form>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Nama Jemaah</th>
                    <th class="px-4 py-3">NIK / No. KK</th>
                    <th class="px-4 py-3">No. HP</th>
                    <th class="px-4 py-3">Paspor Aktif</th>
                    <th class="px-4 py-3 text-center">Transaksi</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($pilgrims as $p)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <a href="{{ route('pilgrims.show', $p) }}" class="font-bold text-slate-900 hover:text-emerald-700">{{ $p->full_name }}</a>
                            <div class="text-xs text-slate-400">{{ $p->gender === 'P' ? 'Perempuan' : 'Laki-laki' }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">
                            <div class="text-slate-800">{{ $p->nik }}</div>
                            @if ($p->no_kk)
                                <div class="text-slate-400">KK: {{ $p->no_kk }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->phone ?? '-' }}</td>
                        <td class="px-4 py-3">
                            @if ($p->activePassport)
                                <span class="font-mono text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">{{ $p->activePassport->passport_number }}</span>
                                @if ($p->activePassport->expiry_date)
                                    <div class="text-[11px] text-slate-400 mt-0.5">Exp: {{ $p->activePassport->expiry_date->format('d M Y') }}</div>
                                @endif
                            @else
                                <span class="text-xs text-slate-400 italic">Belum ada paspor</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            @php $trxCount = (int) $p->registrations_count + (int) $p->saving_ledgers_count; @endphp
                            <div class="inline-flex flex-col items-center gap-1">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $trxCount }}</span>
                                @if ((float) $p->savings_balance > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                                        Tabungan {{ \App\Support\Format::rupiah($p->savings_balance) }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('pilgrims.show', $p) }}" title="Detail & Riwayat Paspor"
                                   class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                                    <x-icon name="eye" class="w-4 h-4" />
                                </a>
                                <a href="{{ route('registrations.create', ['pilgrim_id' => $p->id]) }}" title="Daftarkan ke Paket"
                                   class="w-8 h-8 rounded-lg border border-slate-200 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                                    <x-icon name="plus" class="w-4 h-4" />
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada data jemaah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse ($pilgrims as $p)
            <a href="{{ route('pilgrims.show', $p) }}" class="block bg-white rounded-2xl border border-slate-200 p-4 space-y-2 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-bold text-slate-900">{{ $p->full_name }}</div>
                        <div class="font-mono text-xs text-slate-500">NIK: {{ $p->nik }}</div>
                    </div>
                    @php $trxCount = (int) $p->registrations_count + (int) $p->saving_ledgers_count; @endphp
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">{{ $trxCount }}x</span>
                        @if ((float) $p->savings_balance > 0)
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">Tabungan {{ \App\Support\Format::rupiah($p->savings_balance) }}</span>
                        @endif
                    </div>
                </div>
                <div class="text-xs text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                    <span>Paspor: <strong class="text-slate-700">{{ $p->activePassport?->passport_number ?? 'Belum ada' }}</strong></span>
                    <span>{{ $p->phone ?? '-' }}</span>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">Belum ada data jemaah.</div>
        @endforelse
    </div>

    <div>{{ $pilgrims->links() }}</div>
</div>
@endsection

