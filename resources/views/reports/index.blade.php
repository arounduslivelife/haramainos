@extends('layouts.app')

@section('title', 'Laporan')
@section('page_title', 'Laporan')

@section('content')
<div class="space-y-5"
     x-data="{
        activeTab: 'cash-bank',
        baseDataUrl: '{{ url('/reports/data') }}',
        basePrintUrl: '{{ url('/reports/print') }}',
        baseCsvUrl: '{{ url('/reports/csv') }}',
        tabs: {
            'cash-bank': {
                loaded: false, loading: false, data: null,
                filters: { start_date: '{{ $defaultStart }}', end_date: '{{ $defaultEnd }}', coa_id: '' }
            },
            'profit-loss': {
                loaded: false, loading: false, data: null,
                filters: { start_date: '{{ $defaultStart }}', end_date: '{{ $defaultEnd }}', package_id: '' }
            },
            'receivables': {
                loaded: false, loading: false, data: null,
                filters: { start_date: '{{ $defaultStart }}', end_date: '{{ $defaultEnd }}', package_id: '', payment_method_id: '' }
            },
            'savings': {
                loaded: false, loading: false, data: null,
                filters: { start_date: '{{ $defaultStart }}', end_date: '{{ $defaultEnd }}', search: '' }
            },
            'balance-ledger': {
                loaded: false, loading: false, data: null,
                filters: { start_date: '{{ $defaultStart }}', end_date: '{{ $defaultEnd }}', coa_id: '' }
            },
            'operations': {
                loaded: false, loading: false, data: null,
                filters: { package_id: '', status: '' }
            }
        },
        init() {
            this.loadTab('cash-bank');
        },
        switchTab(tab) {
            this.activeTab = tab;
            if (!this.tabs[tab].loaded && !this.tabs[tab].loading) {
                this.loadTab(tab);
            }
        },
        queryString(tab) {
            const f = this.tabs[tab].filters;
            const p = new URLSearchParams();
            Object.entries(f).forEach(([k, v]) => {
                if (v !== '' && v !== null && v !== undefined) p.set(k, v);
            });
            return p.toString();
        },
        actionUrl(kind, tab) {
            const base = kind === 'print' ? this.basePrintUrl : this.baseCsvUrl;
            const qs = this.queryString(tab);
            return base + '/' + tab + (qs ? ('?' + qs) : '');
        },
        async loadTab(tab, force = false) {
            const t = this.tabs[tab];
            if (t.loaded && !force) return;
            t.loading = true;
            try {
                const qs = this.queryString(tab);
                const res = await fetch(this.baseDataUrl + '/' + tab + (qs ? ('?' + qs) : ''), {
                    headers: { 'Accept': 'application/json' }
                });
                t.data = await res.json();
                t.loaded = true;
            } catch (e) {
                console.error(e);
            } finally {
                t.loading = false;
            }
        }
     }">

    {{-- Tab Navigation Bar (Sticky-friendly, horizontal scroll on mobile) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-2 shadow-xs overflow-x-auto">
        <div class="flex items-center gap-1.5 min-w-max">
            <button type="button" @click="switchTab('cash-bank')"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'cash-bank' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="wallet" class="w-4 h-4 shrink-0" />
                <span>Kas &amp; Bank</span>
            </button>
            <button type="button" @click="switchTab('profit-loss')"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'profit-loss' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="bar-chart" class="w-4 h-4 shrink-0" />
                <span>Laba Rugi</span>
            </button>
            <button type="button" @click="switchTab('receivables')"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'receivables' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="clock" class="w-4 h-4 shrink-0" />
                <span>Piutang &amp; Pembayaran</span>
            </button>
            <button type="button" @click="switchTab('savings')"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'savings' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="landmark" class="w-4 h-4 shrink-0" />
                <span>Tabungan Jemaah</span>
            </button>
            <button type="button" @click="switchTab('balance-ledger')"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'balance-ledger' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="book-open" class="w-4 h-4 shrink-0" />
                <span>Neraca &amp; Buku Besar</span>
            </button>
            <button type="button" @click="switchTab('operations')"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'operations' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="plane" class="w-4 h-4 shrink-0" />
                <span>Operasional &amp; Manifest</span>
            </button>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: KAS & BANK (ARUS KAS)                                          --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'cash-bank'" class="space-y-5">
        <form @submit.prevent="loadTab('cash-bank', true)" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3 shadow-xs">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
                <input type="date" x-model="tabs['cash-bank'].filters.start_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" x-model="tabs['cash-bank'].filters.end_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div class="min-w-[180px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Rekening Kas / Bank</label>
                <select x-model="tabs['cash-bank'].filters.coa_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Kas &amp; Bank</option>
                    @foreach ($cashBankCoas as $c)
                        <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit" title="Terapkan Filter" class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                    <x-icon name="search" class="w-4 h-4" />
                </button>
                <a :href="actionUrl('print', 'cash-bank')" target="_blank" title="Cetak / Simpan PDF" class="w-9 h-9 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                    <x-icon name="printer" class="w-4 h-4" />
                </a>
                <a :href="actionUrl('csv', 'cash-bank')" title="Export Excel / CSV" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                    <x-icon name="download" class="w-4 h-4" />
                </a>
            </div>
        </form>

        <div x-show="tabs['cash-bank'].loading" class="p-10 text-center text-sm text-slate-500 bg-white rounded-2xl border border-slate-200">Memuat laporan Kas &amp; Bank...</div>

        <template x-if="!tabs['cash-bank'].loading && tabs['cash-bank'].data">
            <div class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Kas Masuk (Periode)</div>
                        <div class="mt-1 text-xl font-bold font-mono text-emerald-700" x-text="tabs['cash-bank'].data.summary.total_in_fmt"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Kas Keluar (Periode)</div>
                        <div class="mt-1 text-xl font-bold font-mono text-rose-600" x-text="tabs['cash-bank'].data.summary.total_out_fmt"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Total Saldo Kas &amp; Bank</div>
                        <div class="mt-1 text-xl font-bold font-mono text-slate-900" x-text="tabs['cash-bank'].data.summary.total_balance_fmt"></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <template x-for="cb in tabs['cash-bank'].data.balances" :key="'cb-' + cb.id">
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                            <div class="text-xs font-mono text-slate-400" x-text="cb.code"></div>
                            <div class="font-bold text-slate-800" x-text="cb.name"></div>
                            <div class="mt-2 text-lg font-bold font-mono" :class="cb.balance >= 0 ? 'text-emerald-700' : 'text-rose-600'" x-text="cb.balance_fmt"></div>
                            <div class="text-[11px] text-slate-400 mt-1" x-text="'Masuk: ' + cb.debit_fmt + ' • Keluar: ' + cb.credit_fmt"></div>
                        </div>
                    </template>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="font-bold text-slate-900 text-sm">Rincian Mutasi Kas &amp; Bank</h3>
                        <span class="text-xs text-slate-400" x-text="tabs['cash-bank'].data.period_label"></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">No. Jurnal</th>
                                    <th class="px-4 py-3">Rekening</th>
                                    <th class="px-4 py-3">Keterangan</th>
                                    <th class="px-4 py-3 text-right">Masuk</th>
                                    <th class="px-4 py-3 text-right">Keluar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(m, idx) in tabs['cash-bank'].data.mutations" :key="'cm-' + idx">
                                    <tr>
                                        <td class="px-4 py-2.5 text-xs text-slate-600 whitespace-nowrap" x-text="m.date"></td>
                                        <td class="px-4 py-2.5 font-mono text-xs text-slate-700" x-text="m.journal_no"></td>
                                        <td class="px-4 py-2.5 text-xs font-semibold text-slate-800" x-text="m.coa_code + ' ' + m.coa_name"></td>
                                        <td class="px-4 py-2.5 text-xs text-slate-600" x-text="m.description"></td>
                                        <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold text-emerald-700" x-text="m.debit_fmt"></td>
                                        <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold text-rose-600" x-text="m.credit_fmt"></td>
                                    </tr>
                                </template>
                                <tr x-show="tabs['cash-bank'].data.mutations.length === 0">
                                    <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-400">Tidak ada mutasi kas/bank pada periode ini.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 2: LABA RUGI (PER PAKET & PERUSAHAAN)                             --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'profit-loss'" x-cloak class="space-y-5">
        <form @submit.prevent="loadTab('profit-loss', true)" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3 shadow-xs">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal (Perusahaan)</label>
                <input type="date" x-model="tabs['profit-loss'].filters.start_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" x-model="tabs['profit-loss'].filters.end_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div class="min-w-[200px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Filter Paket</label>
                <select x-model="tabs['profit-loss'].filters.package_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Paket</option>
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}">{{ $pkg->code }} — {{ $pkg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit" title="Terapkan Filter" class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                    <x-icon name="search" class="w-4 h-4" />
                </button>
                <a :href="actionUrl('print', 'profit-loss')" target="_blank" title="Cetak / Simpan PDF" class="w-9 h-9 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                    <x-icon name="printer" class="w-4 h-4" />
                </a>
                <a :href="actionUrl('csv', 'profit-loss')" title="Export Excel / CSV" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                    <x-icon name="download" class="w-4 h-4" />
                </a>
            </div>
        </form>

        <div x-show="tabs['profit-loss'].loading" class="p-10 text-center text-sm text-slate-500 bg-white rounded-2xl border border-slate-200">Memuat laporan Laba Rugi...</div>

        <template x-if="!tabs['profit-loss'].loading && tabs['profit-loss'].data">
            <div class="space-y-5">
                {{-- Ringkasan Laba Rugi Perusahaan --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Pendapatan Perusahaan (Jurnal)</div>
                        <div class="mt-1 text-xl font-bold font-mono text-emerald-700" x-text="tabs['profit-loss'].data.company_summary.total_revenue_fmt"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Total HPP &amp; Beban Kantor</div>
                        <div class="mt-1 text-xl font-bold font-mono text-rose-600" x-text="tabs['profit-loss'].data.company_summary.total_expense_fmt"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Laba / Rugi Bersih Periode</div>
                        <div class="mt-1 text-xl font-bold font-mono"
                             :class="tabs['profit-loss'].data.company_summary.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-600'"
                             x-text="tabs['profit-loss'].data.company_summary.net_profit_fmt"></div>
                    </div>
                </div>

                {{-- Laba Rugi Per Paket --}}
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                    <div class="px-5 py-3.5 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-sm">Laba / Rugi per Paket</h3>
                        <p class="text-xs text-slate-500">Total tagihan jemaah dikurangi HPP perlengkapan perusahaan dan kas keluar biaya paket.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3">Paket</th>
                                    <th class="px-4 py-3 text-center">Jemaah</th>
                                    <th class="px-4 py-3 text-right">Total Tagihan</th>
                                    <th class="px-4 py-3 text-right">HPP Perlengkapan</th>
                                    <th class="px-4 py-3 text-right">Biaya Paket</th>
                                    <th class="px-4 py-3 text-right">Estimasi Laba</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="pr in tabs['profit-loss'].data.packages" :key="'pl-' + pr.id">
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-slate-900 text-sm" x-text="pr.name"></div>
                                            <div class="text-xs text-slate-400" x-text="pr.code + ' • ' + pr.type + ' • ' + pr.departure_date + ' • ' + pr.status"></div>
                                        </td>
                                        <td class="px-4 py-3 text-center font-semibold" x-text="pr.pilgrim_count"></td>
                                        <td class="px-4 py-3 text-right font-mono text-xs" x-text="pr.total_billed_fmt"></td>
                                        <td class="px-4 py-3 text-right font-mono text-xs text-slate-600" x-text="pr.equipment_hpp_fmt"></td>
                                        <td class="px-4 py-3 text-right font-mono text-xs text-rose-600" x-text="pr.package_expenses_fmt"></td>
                                        <td class="px-4 py-3 text-right font-mono font-bold text-xs" :class="pr.profit >= 0 ? 'text-emerald-700' : 'text-rose-600'" x-text="pr.profit_fmt"></td>
                                    </tr>
                                </template>
                                <tr x-show="tabs['profit-loss'].data.packages.length === 0">
                                    <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-400">Belum ada data paket.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Rincian Akun Pendapatan & Beban Perusahaan --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2 shadow-xs">
                        <h3 class="font-bold text-slate-900 text-sm">Rincian Pendapatan (COA 4xxx)</h3>
                        <template x-for="r in tabs['profit-loss'].data.revenues" :key="'rev-' + r.code">
                            <div class="flex justify-between text-xs py-1.5 border-b border-slate-100">
                                <span x-text="r.code + ' — ' + r.name"></span>
                                <span class="font-mono font-bold text-emerald-700" x-text="r.amount_fmt"></span>
                            </div>
                        </template>
                        <div x-show="tabs['profit-loss'].data.revenues.length === 0" class="text-xs text-slate-400 py-4 text-center">Belum ada jurnal pendapatan pada periode ini.</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2 shadow-xs">
                        <h3 class="font-bold text-slate-900 text-sm">Rincian HPP &amp; Beban (COA 5xxx)</h3>
                        <template x-for="e in tabs['profit-loss'].data.expenses" :key="'exp-' + e.code">
                            <div class="flex justify-between text-xs py-1.5 border-b border-slate-100">
                                <span x-text="e.code + ' — ' + e.name"></span>
                                <span class="font-mono font-bold text-rose-600" x-text="e.amount_fmt"></span>
                            </div>
                        </template>
                        <div x-show="tabs['profit-loss'].data.expenses.length === 0" class="text-xs text-slate-400 py-4 text-center">Belum ada jurnal beban pada periode ini.</div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 3: PIUTANG & PEMBAYARAN JEMAAH                                    --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'receivables'" x-cloak class="space-y-5">
        <form @submit.prevent="loadTab('receivables', true)" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3 shadow-xs">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal (Kwitansi)</label>
                <input type="date" x-model="tabs['receivables'].filters.start_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" x-model="tabs['receivables'].filters.end_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div class="min-w-[180px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Filter Paket (Piutang)</label>
                <select x-model="tabs['receivables'].filters.package_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Paket</option>
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}">{{ $pkg->code }} — {{ $pkg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[160px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Metode Bayar</label>
                <select x-model="tabs['receivables'].filters.payment_method_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Metode</option>
                    @foreach ($paymentMethods as $pm)
                        <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit" title="Terapkan Filter" class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                    <x-icon name="search" class="w-4 h-4" />
                </button>
                <a :href="actionUrl('print', 'receivables')" target="_blank" title="Cetak / Simpan PDF" class="w-9 h-9 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                    <x-icon name="printer" class="w-4 h-4" />
                </a>
                <a :href="actionUrl('csv', 'receivables')" title="Export Excel / CSV" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                    <x-icon name="download" class="w-4 h-4" />
                </a>
            </div>
        </form>

        <div x-show="tabs['receivables'].loading" class="p-10 text-center text-sm text-slate-500 bg-white rounded-2xl border border-slate-200">Memuat laporan Piutang &amp; Pembayaran...</div>

        <template x-if="!tabs['receivables'].loading && tabs['receivables'].data">
            <div class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Total Piutang Jemaah</div>
                        <div class="mt-1 text-xl font-bold font-mono text-amber-600" x-text="tabs['receivables'].data.summary.total_receivable_fmt"></div>
                        <div class="text-xs text-slate-500 mt-0.5" x-text="tabs['receivables'].data.summary.receivable_count + ' jemaah belum lunas'"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Pembayaran Masuk (Periode)</div>
                        <div class="mt-1 text-xl font-bold font-mono text-emerald-700" x-text="tabs['receivables'].data.summary.total_payments_fmt"></div>
                        <div class="text-xs text-slate-500 mt-0.5" x-text="tabs['receivables'].data.summary.payment_count + ' kwitansi diterbitkan'"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Periode Filter</div>
                        <div class="mt-1 text-sm font-bold text-slate-800" x-text="tabs['receivables'].data.period_label"></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                        <h3 class="font-bold text-slate-900 text-sm">Daftar Sisa Tagihan Jemaah</h3>
                        <div class="divide-y divide-slate-100">
                            <template x-for="r in tabs['receivables'].data.receivables" :key="'rec-' + r.id">
                                <div class="py-2.5 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <a :href="r.detail_url" class="font-bold text-xs text-slate-900 hover:text-emerald-700 truncate block" x-text="r.pilgrim_name"></a>
                                        <div class="text-[11px] text-slate-400" x-text="r.package_name + ' • ' + r.registration_no"></div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="font-mono font-bold text-xs text-amber-600" x-text="r.remaining_balance_fmt"></span>
                                        <a x-show="r.wa_url" :href="r.wa_url" target="_blank" title="Ingatkan via WhatsApp"
                                           class="w-7 h-7 rounded-lg bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                                            <x-icon name="message-circle" class="w-3.5 h-3.5" />
                                        </a>
                                        <a :href="r.pay_url" title="Terima Pembayaran"
                                           class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                                            <x-icon name="wallet" class="w-3.5 h-3.5" />
                                        </a>
                                    </div>
                                </div>
                            </template>
                            <div x-show="tabs['receivables'].data.receivables.length === 0" class="py-6 text-center text-xs text-slate-400">Semua tagihan jemaah sudah lunas.</div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                        <h3 class="font-bold text-slate-900 text-sm">Rekap Kwitansi Pembayaran Masuk</h3>
                        <div class="divide-y divide-slate-100">
                            <template x-for="(pay, pIdx) in tabs['receivables'].data.payments" :key="'pay-' + pIdx">
                                <div class="py-2.5 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="font-bold text-xs text-slate-900 truncate" x-text="pay.payer"></div>
                                        <div class="text-[11px] text-slate-400" x-text="pay.receipt_no + ' • ' + pay.date + ' • ' + pay.type_label + ' • ' + pay.method"></div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="font-mono font-bold text-xs text-emerald-700" x-text="pay.amount_fmt"></span>
                                        <a :href="pay.print_url" target="_blank" title="Cetak Kwitansi"
                                           class="w-7 h-7 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                                            <x-icon name="printer" class="w-3.5 h-3.5" />
                                        </a>
                                    </div>
                                </div>
                            </template>
                            <div x-show="tabs['receivables'].data.payments.length === 0" class="py-6 text-center text-xs text-slate-400">Tidak ada pembayaran pada periode ini.</div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 4: TABUNGAN JEMAAH                                                --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'savings'" x-cloak class="space-y-5">
        <form @submit.prevent="loadTab('savings', true)" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3 shadow-xs">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal (Mutasi)</label>
                <input type="date" x-model="tabs['savings'].filters.start_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" x-model="tabs['savings'].filters.end_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Cari Jemaah / NIK</label>
                <input type="text" x-model="tabs['savings'].filters.search" placeholder="Nama atau NIK jemaah..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit" title="Terapkan Filter" class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                    <x-icon name="search" class="w-4 h-4" />
                </button>
                <a :href="actionUrl('print', 'savings')" target="_blank" title="Cetak / Simpan PDF" class="w-9 h-9 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                    <x-icon name="printer" class="w-4 h-4" />
                </a>
                <a :href="actionUrl('csv', 'savings')" title="Export Excel / CSV" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                    <x-icon name="download" class="w-4 h-4" />
                </a>
            </div>
        </form>

        <div x-show="tabs['savings'].loading" class="p-10 text-center text-sm text-slate-500 bg-white rounded-2xl border border-slate-200">Memuat laporan Tabungan Jemaah...</div>

        <template x-if="!tabs['savings'].loading && tabs['savings'].data">
            <div class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Total Saldo Tabungan</div>
                        <div class="mt-1 text-xl font-bold font-mono text-indigo-700" x-text="tabs['savings'].data.summary.total_balance_fmt"></div>
                        <div class="text-xs text-slate-500 mt-0.5" x-text="tabs['savings'].data.summary.sav_pilgrims_count + ' jemaah menabung'"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Setoran Masuk (Periode)</div>
                        <div class="mt-1 text-xl font-bold font-mono text-emerald-700" x-text="tabs['savings'].data.summary.period_in_fmt"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Pemakaian Tabungan (Periode)</div>
                        <div class="mt-1 text-xl font-bold font-mono text-rose-600" x-text="tabs['savings'].data.summary.period_out_fmt"></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                        <h3 class="font-bold text-slate-900 text-sm">Saldo Tabungan per Jemaah</h3>
                        <div class="divide-y divide-slate-100">
                            <template x-for="sp in tabs['savings'].data.pilgrims" :key="'sp-' + sp.id">
                                <div class="py-2.5 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <a :href="sp.profile_url" class="font-bold text-xs text-slate-900 hover:text-emerald-700 truncate block" x-text="sp.full_name"></a>
                                        <div class="font-mono text-[11px] text-slate-400" x-text="'NIK: ' + sp.nik + ' • ' + sp.phone"></div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="font-mono font-bold text-xs text-indigo-700" x-text="sp.savings_balance_fmt"></span>
                                        <a x-show="!sp.has_active_package" :href="sp.register_url"
                                           class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold hover:bg-emerald-700">Pilih Paket</a>
                                        <a x-show="sp.has_active_package" :href="sp.active_registration_url"
                                           class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-semibold hover:bg-emerald-100 max-w-[180px] truncate"
                                           x-text="sp.active_package_label"></a>
                                    </div>
                                </div>
                            </template>
                            <div x-show="tabs['savings'].data.pilgrims.length === 0" class="py-6 text-center text-xs text-slate-400">Belum ada jemaah dengan saldo tabungan aktif.</div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                        <h3 class="font-bold text-slate-900 text-sm">Riwayat Mutasi Tabungan</h3>
                        <div class="divide-y divide-slate-100">
                            <template x-for="(l, lIdx) in tabs['savings'].data.ledgers" :key="'sl-' + lIdx">
                                <div class="py-2.5 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-800 truncate" x-text="l.pilgrim_name"></div>
                                        <div class="text-[11px] text-slate-400 truncate" x-text="l.date + ' • ' + l.description"></div>
                                    </div>
                                    <div class="text-right font-mono shrink-0">
                                        <div class="font-bold" :class="l.direction === 'credit' ? 'text-emerald-700' : 'text-rose-600'"
                                             x-text="(l.direction === 'credit' ? '+ ' : '- ') + l.amount_fmt"></div>
                                        <div class="text-[10px] text-slate-400" x-text="'Saldo: ' + l.balance_after_fmt"></div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="tabs['savings'].data.ledgers.length === 0" class="py-6 text-center text-xs text-slate-400">Tidak ada mutasi tabungan pada periode ini.</div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 5: NERACA & BUKU BESAR (AKUNTANSI)                                --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'balance-ledger'" x-cloak class="space-y-5">
        <form @submit.prevent="loadTab('balance-ledger', true)" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3 shadow-xs">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal (Buku Besar)</label>
                <input type="date" x-model="tabs['balance-ledger'].filters.start_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal (Posisi Neraca)</label>
                <input type="date" x-model="tabs['balance-ledger'].filters.end_date" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            </div>
            <div class="min-w-[200px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Filter Akun (COA)</label>
                <select x-model="tabs['balance-ledger'].filters.coa_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Akun</option>
                    @foreach ($allCoas as $c)
                        <option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit" title="Terapkan Filter" class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                    <x-icon name="search" class="w-4 h-4" />
                </button>
                <a :href="actionUrl('print', 'balance-ledger')" target="_blank" title="Cetak / Simpan PDF" class="w-9 h-9 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                    <x-icon name="printer" class="w-4 h-4" />
                </a>
                <a :href="actionUrl('csv', 'balance-ledger')" title="Export Excel / CSV" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                    <x-icon name="download" class="w-4 h-4" />
                </a>
            </div>
        </form>

        <div x-show="tabs['balance-ledger'].loading" class="p-10 text-center text-sm text-slate-500 bg-white rounded-2xl border border-slate-200">Memuat Neraca &amp; Buku Besar...</div>

        <template x-if="!tabs['balance-ledger'].loading && tabs['balance-ledger'].data">
            <div class="space-y-5">
                {{-- Ringkasan Neraca --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2 shadow-xs">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <h3 class="font-bold text-slate-900 text-sm">Aset (Aktiva)</h3>
                            <span class="font-mono font-bold text-sm text-emerald-700" x-text="tabs['balance-ledger'].data.balance_sheet.total_assets_fmt"></span>
                        </div>
                        <template x-for="a in tabs['balance-ledger'].data.balance_sheet.assets" :key="'ast-' + a.code">
                            <div class="flex justify-between text-xs py-1">
                                <span x-text="a.code + ' — ' + a.name"></span>
                                <span class="font-mono font-semibold text-slate-800" x-text="a.balance_fmt"></span>
                            </div>
                        </template>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <h3 class="font-bold text-slate-900 text-sm">Kewajiban &amp; Ekuitas (Pasiva)</h3>
                            <span class="font-mono font-bold text-sm text-slate-900" x-text="tabs['balance-ledger'].data.balance_sheet.total_liab_equity_fmt"></span>
                        </div>
                        <div class="space-y-1">
                            <div class="text-[11px] font-bold uppercase text-slate-400">Kewajiban</div>
                            <template x-for="lb in tabs['balance-ledger'].data.balance_sheet.liabilities" :key="'lb-' + lb.code">
                                <div class="flex justify-between text-xs py-0.5">
                                    <span x-text="lb.code + ' — ' + lb.name"></span>
                                    <span class="font-mono font-semibold text-slate-800" x-text="lb.balance_fmt"></span>
                                </div>
                            </template>
                        </div>
                        <div class="space-y-1 pt-2 border-t border-slate-100">
                            <div class="text-[11px] font-bold uppercase text-slate-400">Ekuitas</div>
                            <template x-for="eq in tabs['balance-ledger'].data.balance_sheet.equities" :key="'eq-' + eq.code">
                                <div class="flex justify-between text-xs py-0.5">
                                    <span x-text="eq.code + ' — ' + eq.name"></span>
                                    <span class="font-mono font-semibold text-slate-800" x-text="eq.balance_fmt"></span>
                                </div>
                            </template>
                            <div class="flex justify-between text-xs py-0.5 font-semibold text-emerald-700">
                                <span>Laba / (Rugi) Periode Berjalan</span>
                                <span class="font-mono" x-text="tabs['balance-ledger'].data.balance_sheet.current_earnings_fmt"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Buku Besar --}}
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                    <div class="px-5 py-3.5 border-b border-slate-100">
                        <h3 class="font-bold text-slate-900 text-sm">Buku Besar / Riwayat Jurnal</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">No. Jurnal</th>
                                    <th class="px-4 py-3">Akun (COA)</th>
                                    <th class="px-4 py-3">Keterangan</th>
                                    <th class="px-4 py-3 text-right">Debit</th>
                                    <th class="px-4 py-3 text-right">Kredit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(l, idx) in tabs['balance-ledger'].data.ledger" :key="'bl-' + idx">
                                    <tr>
                                        <td class="px-4 py-2.5 text-xs text-slate-600 whitespace-nowrap" x-text="l.date"></td>
                                        <td class="px-4 py-2.5 font-mono text-xs text-slate-700" x-text="l.journal_no"></td>
                                        <td class="px-4 py-2.5 text-xs font-semibold text-slate-800" x-text="l.coa_code + ' ' + l.coa_name"></td>
                                        <td class="px-4 py-2.5 text-xs text-slate-600" x-text="l.description"></td>
                                        <td class="px-4 py-2.5 text-right font-mono text-xs text-slate-800" x-text="l.debit_fmt"></td>
                                        <td class="px-4 py-2.5 text-right font-mono text-xs text-slate-800" x-text="l.credit_fmt"></td>
                                    </tr>
                                </template>
                                <tr x-show="tabs['balance-ledger'].data.ledger.length === 0">
                                    <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-400">Tidak ada baris jurnal pada periode ini.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 6: OPERASIONAL & MANIFEST PAKET                                   --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'operations'" x-cloak class="space-y-5">
        <form @submit.prevent="loadTab('operations', true)" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3 shadow-xs">
            <div class="min-w-[200px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Filter Paket</label>
                <select x-model="tabs['operations'].filters.package_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Paket</option>
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}">{{ $pkg->code }} — {{ $pkg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[150px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status Paket</label>
                <select x-model="tabs['operations'].filters.status" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Status</option>
                    <option value="open">Buka Pendaftaran</option>
                    <option value="departed">Sudah Berangkat</option>
                    <option value="completed">Selesai</option>
                </select>
            </div>
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit" title="Terapkan Filter" class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                    <x-icon name="search" class="w-4 h-4" />
                </button>
                <a :href="actionUrl('print', 'operations')" target="_blank" title="Cetak / Simpan PDF" class="w-9 h-9 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                    <x-icon name="printer" class="w-4 h-4" />
                </a>
                <a :href="actionUrl('csv', 'operations')" title="Export Excel / CSV" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                    <x-icon name="download" class="w-4 h-4" />
                </a>
            </div>
        </form>

        <div x-show="tabs['operations'].loading" class="p-10 text-center text-sm text-slate-500 bg-white rounded-2xl border border-slate-200">Memuat laporan Operasional &amp; Manifest...</div>

        <template x-if="!tabs['operations'].loading && tabs['operations'].data">
            <div class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Total Jemaah</div>
                        <div class="mt-1 text-xl font-bold font-mono text-slate-900" x-text="tabs['operations'].data.summary.total_pilgrims + ' jemaah'"></div>
                        <div class="text-xs text-slate-500 mt-0.5" x-text="tabs['operations'].data.summary.package_count + ' paket ditampilkan'"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Paspor Perlu Perhatian</div>
                        <div class="mt-1 text-xl font-bold font-mono text-rose-600" x-text="tabs['operations'].data.summary.total_passport_issues + ' jemaah'"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-slate-400">Belum Vaksin Aktif</div>
                        <div class="mt-1 text-xl font-bold font-mono text-amber-600" x-text="tabs['operations'].data.summary.total_vaccine_pending + ' jemaah'"></div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3">Paket</th>
                                    <th class="px-4 py-3 text-center">Terisi / Kuota</th>
                                    <th class="px-4 py-3 text-center">Dokumen Lengkap</th>
                                    <th class="px-4 py-3 text-center">Paspor Masalah</th>
                                    <th class="px-4 py-3 text-center">Belum Vaksin</th>
                                    <th class="px-4 py-3 text-center">Barang Selesai</th>
                                    <th class="px-4 py-3 text-right">Manifest</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="op in tabs['operations'].data.packages" :key="'op-' + op.id">
                                    <tr>
                                        <td class="px-4 py-3">
                                            <a :href="op.operations_url" class="font-bold text-slate-900 hover:text-emerald-700" x-text="op.name"></a>
                                            <div class="text-xs text-slate-400" x-text="op.code + ' • ' + op.type + ' • ' + op.departure_date + ' • ' + op.status"></div>
                                        </td>
                                        <td class="px-4 py-3 text-center font-mono font-semibold" x-text="op.pilgrim_count + ' / ' + op.quota"></td>
                                        <td class="px-4 py-3 text-center font-mono font-semibold text-emerald-700" x-text="op.docs_ready"></td>
                                        <td class="px-4 py-3 text-center font-mono font-semibold" :class="op.passport_issues > 0 ? 'text-rose-600' : 'text-slate-400'" x-text="op.passport_issues"></td>
                                        <td class="px-4 py-3 text-center font-mono font-semibold" :class="op.vaccine_pending > 0 ? 'text-amber-600' : 'text-slate-400'" x-text="op.vaccine_pending"></td>
                                        <td class="px-4 py-3 text-center font-mono font-semibold text-slate-700" x-text="op.equipment_done"></td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a :href="op.manifest_print_url" target="_blank" title="Cetak Manifest"
                                                   class="w-8 h-8 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                                                    <x-icon name="printer" class="w-4 h-4" />
                                                </a>
                                                <a :href="op.manifest_csv_url" title="Export Manifest CSV"
                                                   class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                                                    <x-icon name="download" class="w-4 h-4" />
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="tabs['operations'].data.packages.length === 0">
                                    <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-400">Belum ada data paket.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
@endsection
