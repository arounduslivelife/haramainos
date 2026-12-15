@extends('layouts.app')

@section('title', 'Jurnal Umum & Biaya Kantor')
@section('page_title', 'Jurnal Umum & Biaya Kantor')

@section('header_actions')
    <a href="{{ route('journals.create') }}" title="Input Jurnal / Biaya Kantor Baru"
       class="w-10 h-10 shrink-0 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs">
        <x-icon name="plus" class="w-5 h-5" />
    </a>
@endsection

@section('content')
<div class="space-y-4">
    {{-- Quick Shortcuts --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('journals.create', ['tab' => 'general_expense']) }}"
           class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-emerald-300 transition shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 shrink-0 rounded-xl bg-rose-50 text-rose-600 inline-flex items-center justify-center">
                <x-icon name="receipt" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <div class="font-bold text-slate-900 text-sm truncate">Biaya Kantor</div>
                <div class="text-[11px] text-slate-500 truncate">Listrik, sewa, gaji, dll.</div>
            </div>
        </a>
        <a href="{{ route('journals.create', ['tab' => 'opening_balance']) }}"
           class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-emerald-300 transition shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 shrink-0 rounded-xl bg-emerald-50 text-emerald-600 inline-flex items-center justify-center">
                <x-icon name="landmark" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <div class="font-bold text-slate-900 text-sm truncate">Kas Awal / Modal</div>
                <div class="text-[11px] text-slate-500 truncate">Saldo awal kas &amp; bank</div>
            </div>
        </a>
        <a href="{{ route('journals.create', ['tab' => 'transfer']) }}"
           class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-emerald-300 transition shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 shrink-0 rounded-xl bg-sky-50 text-sky-600 inline-flex items-center justify-center">
                <x-icon name="refresh" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <div class="font-bold text-slate-900 text-sm truncate">Pindah Dana</div>
                <div class="text-[11px] text-slate-500 truncate">Mutasi antar kas/bank</div>
            </div>
        </a>
        <a href="{{ route('journals.create', ['tab' => 'manual']) }}"
           class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-emerald-300 transition shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 shrink-0 rounded-xl bg-indigo-50 text-indigo-600 inline-flex items-center justify-center">
                <x-icon name="book-open" class="w-5 h-5" />
            </div>
            <div class="min-w-0">
                <div class="font-bold text-slate-900 text-sm truncate">Jurnal Manual</div>
                <div class="text-[11px] text-slate-500 truncate">Debit &amp; Kredit bebas</div>
            </div>
        </a>
    </div>

    {{-- Filter --}}
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. jurnal atau deskripsi..."
               class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        <select name="source" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Jurnal</option>
            <option value="manual" @selected(request('source') === 'manual')>Jurnal Manual / Biaya Umum</option>
            <option value="auto" @selected(request('source') === 'auto')>Jurnal Otomatis Transaksi</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" title="Filter" class="w-10 h-10 shrink-0 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center">
                <x-icon name="filter" class="w-4 h-4" />
            </button>
            <a href="{{ route('journals.index') }}" title="Reset" class="w-10 h-10 shrink-0 rounded-xl border border-slate-300 text-slate-600 inline-flex items-center justify-center">
                <x-icon name="rotate-ccw" class="w-4 h-4" />
            </a>
        </div>
    </form>

    {{-- Daftar Jurnal --}}
    <div class="space-y-3">
        @forelse ($journals as $j)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono text-xs font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">{{ $j->journal_no }}</span>
                        <span class="text-xs text-slate-500">{{ $j->entry_date->format('d M Y') }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $j->reference_type ? 'bg-slate-100 text-slate-600' : 'bg-indigo-50 text-indigo-700' }}">
                            {{ $j->reference_type ? 'Otomatis' : 'Manual / Umum' }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-400">Oleh: {{ $j->creator?->name ?? 'Sistem' }}</div>
                </div>

                <div class="font-semibold text-sm text-slate-900">{{ $j->description }}</div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="text-slate-400 border-b border-slate-100">
                                <th class="py-1.5 text-left font-semibold">Akun COA</th>
                                <th class="py-1.5 text-left font-semibold">Memo</th>
                                <th class="py-1.5 text-right font-semibold">Debit</th>
                                <th class="py-1.5 text-right font-semibold">Kredit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 font-mono">
                            @foreach ($j->lines as $line)
                                <tr>
                                    <td class="py-1.5 {{ $line->credit > 0 ? 'pl-4 text-slate-600' : 'text-slate-900 font-semibold' }}">
                                        {{ $line->coa->code }} — {{ $line->coa->name }}
                                    </td>
                                    <td class="py-1.5 font-sans text-slate-500">{{ $line->memo ?? '-' }}</td>
                                    <td class="py-1.5 text-right text-emerald-700">{{ $line->debit > 0 ? \App\Support\Format::rupiah($line->debit, false) : '-' }}</td>
                                    <td class="py-1.5 text-right text-rose-600">{{ $line->credit > 0 ? \App\Support\Format::rupiah($line->credit, false) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                Belum ada catatan jurnal. Mulai dengan mencatat <strong>Kas Awal / Modal</strong> di tombol atas.
            </div>
        @endforelse
    </div>

    <div>{{ $journals->links() }}</div>
</div>
@endsection

