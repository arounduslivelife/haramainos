@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
<div class="space-y-6"
     x-data="{
        showBanners: false,
        monitorOpen: false,
        monitorLoading: false,
        monitorData: null,
        filterMode: 'all',
        searchTerm: '',
        highlightedKk: '',
        highlightedSingleId: null,
        familyNote: '',
        issueModalOpen: false,
        selectedPilgrim: null,
        savingsModalOpen: false,

        // Quick Search NIK / Jemaah + Popup Ringkasan 360°
        quickQuery: '',
        quickResults: [],
        quickOpen: false,
        quickSearching: false,
        quickTimer: null,
        quickModalOpen: false,
        quickLoading: false,
        quickData: null,

        scheduleQuickSearch() {
            clearTimeout(this.quickTimer);
            const q = String(this.quickQuery || '').trim();
            if (q.length < 2) {
                this.quickResults = [];
                this.quickOpen = false;
                return;
            }
            this.quickTimer = setTimeout(async () => {
                this.quickSearching = true;
                try {
                    const res = await fetch('{{ route('dashboard.quick-search') }}?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    this.quickResults = Array.isArray(data.results) ? data.results : [];
                    this.quickOpen = true;
                } catch (e) {
                    this.quickResults = [];
                } finally {
                    this.quickSearching = false;
                }
            }, 220);
        },

        async openPilgrimSummary(url) {
            this.quickOpen = false;
            this.quickModalOpen = true;
            this.quickLoading = true;
            this.quickData = null;
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                this.quickData = await res.json();
            } catch (e) {
                this.quickData = null;
            } finally {
                this.quickLoading = false;
            }
        },

        async openPackageMonitor(url) {
            this.monitorOpen = true;
            this.monitorLoading = true;
            this.monitorData = null;
            this.filterMode = 'all';
            this.searchTerm = '';
            this.highlightedKk = '';
            this.highlightedSingleId = null;
            this.familyNote = '';
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                this.monitorData = await res.json();
            } catch (e) {
                this.monitorData = null;
            } finally {
                this.monitorLoading = false;
            }
        },

        toggleFamilyHighlight(p) {
            if (p.no_kk && p.family_size > 1) {
                if (this.highlightedKk === p.no_kk) {
                    this.highlightedKk = '';
                    this.familyNote = '';
                } else {
                    this.highlightedKk = p.no_kk;
                    this.highlightedSingleId = null;
                    this.familyNote = 'Menyorot ikatan keluarga (' + p.family_size + ' jemaah dengan No. KK sama: ' + p.no_kk + ')';
                }
            } else {
                this.highlightedKk = '';
                if (this.highlightedSingleId === p.id) {
                    this.highlightedSingleId = null;
                    this.familyNote = '';
                } else {
                    this.highlightedSingleId = p.id;
                    this.familyNote = p.full_name + ' berangkat sendiri / belum ada anggota lain dengan No. KK sama.' + (p.mahrom_name ? (' (Mahrom: ' + p.mahrom_name + ')') : '');
                }
            }
        },

        isFamilyHighlighted(p) {
            if (this.highlightedKk && p.no_kk === this.highlightedKk) return true;
            if (this.highlightedSingleId && p.id === this.highlightedSingleId) return true;
            return false;
        },

        get filteredPilgrims() {
            if (!this.monitorData || !this.monitorData.pilgrims) return [];
            const q = this.searchTerm.trim().toLowerCase();
            return this.monitorData.pilgrims.filter((p) => {
                if (this.filterMode === 'ready' && !p.is_ready) return false;
                if (this.filterMode === 'attention' && p.is_ready) return false;
                if (q && !p.full_name.toLowerCase().includes(q) && !(p.nik || '').includes(q) && !(p.no_kk || '').includes(q)) return false;
                return true;
            });
        },

        openIssuePopup(p) {
            this.selectedPilgrim = p;
            this.issueModalOpen = true;
        }
     }">

    {{-- Pencarian Cepat Jemaah berdasarkan NIK / Nama / No. KK / HP / Paspor --}}
    <div class="relative" @click.outside="quickOpen = false">
        <div class="bg-white rounded-2xl border border-slate-200 p-3 sm:p-3.5 shadow-xs flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 inline-flex items-center justify-center shrink-0">
                <x-icon name="search" class="w-4 h-4" />
            </span>
            <input type="text" x-model="quickQuery"
                   @input="scheduleQuickSearch()"
                   @focus="if (quickQuery.trim().length >= 2) quickOpen = true"
                   @keydown.escape="quickOpen = false"
                   autocomplete="off"
                   placeholder="Cari cepat jemaah berdasarkan NIK, Nama, No. KK, No. HP, atau No. Paspor..."
                   class="flex-1 bg-transparent text-sm text-slate-800 placeholder:text-slate-400 outline-none">
            <button type="button" x-show="quickQuery.length > 0" x-cloak
                    @click="quickQuery = ''; quickResults = []; quickOpen = false"
                    title="Bersihkan pencarian"
                    class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 inline-flex items-center justify-center shrink-0">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>

        {{-- Dropdown Hasil Live Search --}}
        <div x-show="quickOpen" x-cloak x-transition
             class="absolute left-0 right-0 top-full mt-1.5 z-40 bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden max-h-80 overflow-y-auto">
            <div x-show="quickSearching" class="px-4 py-3 text-xs text-slate-500">Mencari data jemaah...</div>
            <div x-show="!quickSearching && quickResults.length === 0" class="px-4 py-5 text-center text-xs text-slate-500">
                Tidak ada jemaah yang cocok dengan "<span class="font-semibold text-slate-700" x-text="quickQuery"></span>".
            </div>
            <div x-show="!quickSearching && quickResults.length > 0" class="divide-y divide-slate-100">
                <template x-for="item in quickResults" :key="'qs-' + item.id">
                    <button type="button" @click="openPilgrimSummary(item.summary_url)"
                            class="w-full text-left px-4 py-3 hover:bg-emerald-50/70 flex items-center justify-between gap-3 transition cursor-pointer">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-slate-900 truncate" x-text="item.full_name"></div>
                            <div class="font-mono text-[11px] text-slate-500 flex flex-wrap items-center gap-x-2">
                                <span x-text="'NIK: ' + item.nik"></span>
                                <span x-show="item.no_kk" x-text="'• KK: ' + item.no_kk"></span>
                                <span x-show="item.phone" x-text="'• ' + item.phone"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0 flex-wrap justify-end">
                            <span x-show="item.passport_number"
                                  class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-mono font-semibold"
                                  x-text="item.passport_number"></span>
                            <span x-show="item.savings_balance > 0"
                                  class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-mono font-bold"
                                  x-text="'Tabungan ' + item.savings_balance_fmt"></span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold"
                                  x-text="item.trx_count + ' trx'"></span>
                        </div>
                    </button>
                </template>
            </div>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jemaah Terdaftar (Aktif)</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 font-mono">{{ number_format($stats['active_registrations'], 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-slate-500">Total profil jemaah: {{ number_format($stats['total_pilgrims'], 0, ',', '.') }}</div>
        </div>

        {{-- Kartu Paket Aktif Interaktif (Klik untuk Buka Galeri Brosur Portrait) --}}
        <button type="button" @click="showBanners = !showBanners"
                class="text-left bg-white rounded-2xl border-2 p-5 shadow-xs transition group cursor-pointer"
                :class="showBanners ? 'border-emerald-500 ring-2 ring-emerald-200/70' : 'border-emerald-200 hover:border-emerald-400'">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Paket Aktif</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center shrink-0 transition-transform"
                      :class="showBanners ? 'rotate-90' : ''">
                    <x-icon name="chevron-right" class="w-4 h-4" />
                </span>
            </div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 font-mono">{{ number_format($stats['active_packages'], 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-slate-500" x-text="showBanners ? 'Klik untuk sembunyikan banner paket' : 'Klik untuk lihat brosur & monitor jemaah'"></div>
        </button>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sisa Tagihan Jemaah</div>
            <div class="mt-2 text-2xl font-bold text-amber-600 font-mono">{{ \App\Support\Format::rupiah($stats['total_receivable']) }}</div>
            <div class="mt-1 text-xs text-slate-500">Masuk bulan ini: {{ \App\Support\Format::rupiah($stats['total_payments_this_month']) }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Perlengkapan Belum Lengkap</div>
            <div class="mt-2 text-2xl font-bold text-rose-600 font-mono">{{ number_format($stats['pending_equipment'], 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-slate-500">Jemaah menunggu serah terima</div>
        </div>

        {{-- Kartu Tabungan Jemaah Interaktif (Klik untuk Popup Detail Saldo per Jemaah) --}}
        <button type="button" @click="savingsModalOpen = true"
                class="text-left bg-white rounded-2xl border-2 border-indigo-200 hover:border-indigo-400 p-5 shadow-xs transition group cursor-pointer">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-indigo-700">Tabungan Jemaah</span>
                <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-700 inline-flex items-center justify-center shrink-0">
                    <x-icon name="wallet" class="w-4 h-4" />
                </span>
            </div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-700 font-mono">{{ \App\Support\Format::rupiah($stats['total_savings']) }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ number_format($stats['saving_pilgrims_count'], 0, ',', '.') }} jemaah • Klik lihat detail saldo</div>
        </button>
    </div>

    {{-- GALERI BANNER PAKET AKTIF (PORTRAIT BROSUR) — Terbuka saat Kartu Paket Aktif diklik --}}
    <div x-show="showBanners" x-cloak x-transition class="bg-white rounded-2xl border border-emerald-200 p-5 space-y-4 shadow-xs">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-slate-900">Paket Aktif — Klik Banner untuk Monitor Jemaah</h2>
                <p class="text-xs text-slate-500">Klik brosur paket di bawah untuk melihat daftar jemaah, status kelengkapan (✓ / !), dan ikatan keluarga (No. KK).</p>
            </div>
            <button type="button" @click="showBanners = false" title="Tutup Galeri"
                    class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>

        @if ($activePackages->isEmpty())
            <div class="py-8 text-center text-sm text-slate-500">Belum ada paket berstatus aktif.</div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                @foreach ($activePackages as $pkg)
                    @php
                        $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $pkg->name) ?: $pkg->code, 0, 2));
                    @endphp
                    <button type="button"
                            @click="openPackageMonitor('{{ route('dashboard.package-monitor', $pkg) }}')"
                            class="group text-left rounded-2xl overflow-hidden border border-slate-200 hover:border-emerald-500 hover:shadow-md transition flex flex-col bg-slate-50 cursor-pointer">
                        <div class="relative aspect-[3/4] w-full overflow-hidden bg-slate-900">
                            @if ($pkg->banner_path)
                                <img src="{{ asset('storage/' . $pkg->banner_path) }}" alt="{{ $pkg->name }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center p-4 text-center bg-gradient-to-br from-emerald-800 via-emerald-900 to-slate-900 text-white">
                                    <div class="w-16 h-16 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center font-bold text-2xl tracking-wider">
                                        {{ $initials }}
                                    </div>
                                    <div class="mt-3 text-[11px] font-mono text-emerald-200">{{ $pkg->code }}</div>
                                    <div class="mt-1 text-xs font-bold line-clamp-2">{{ $pkg->name }}</div>
                                </div>
                            @endif

                            {{-- Badge Kuota & Status Kesiapan --}}
                            <div class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full bg-slate-950/75 text-white text-[10px] font-bold font-mono backdrop-blur-xs">
                                {{ $pkg->registrations_count }} / {{ $pkg->quota }}
                            </div>
                            <div class="absolute bottom-2 inset-x-2 flex items-center justify-between gap-1 text-[10px] font-bold">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-600/90 text-white inline-flex items-center gap-1">
                                    <x-icon name="check" class="w-3 h-3" /> {{ $pkg->ready_count }}
                                </span>
                                @if ($pkg->attention_count > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-amber-500/95 text-white inline-flex items-center gap-1">
                                        <x-icon name="alert-triangle" class="w-3 h-3" /> {{ $pkg->attention_count }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="p-3 bg-white flex-1 flex flex-col justify-between space-y-1">
                            <div class="font-bold text-xs text-slate-900 line-clamp-2 group-hover:text-emerald-700">{{ $pkg->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $pkg->departure_date->format('d M Y') }}</div>
                        </div>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Jadwal Paket Terdekat (Klik juga langsung buka Monitor Jemaah) --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-slate-900">Jadwal Paket Terdekat</h2>
                <button type="button" @click="showBanners = !showBanners" class="text-xs font-semibold text-emerald-600 hover:underline">
                    <span x-text="showBanners ? 'Sembunyikan Brosur' : 'Tampilkan Brosur'"></span>
                </button>
            </div>

            @if ($activePackages->isEmpty())
                <div class="py-10 text-center text-sm text-slate-500">
                    Belum ada paket umroh aktif. Buat paket di menu <strong>Paket Umroh &amp; Haji</strong>.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($activePackages->take(6) as $pkg)
                        <button type="button"
                                @click="openPackageMonitor('{{ route('dashboard.package-monitor', $pkg) }}')"
                                class="w-full text-left py-3 flex items-center justify-between gap-4 hover:bg-slate-50 px-2 -mx-2 rounded-xl transition cursor-pointer">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($pkg->banner_path)
                                    <img src="{{ asset('storage/' . $pkg->banner_path) }}" alt="" class="w-10 h-12 rounded-lg object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-10 h-12 rounded-lg bg-emerald-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($pkg->code, 0, 2)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 truncate">{{ $pkg->name }}</div>
                                    <div class="text-xs text-slate-500">Berangkat: {{ $pkg->departure_date->format('d M Y') }} • {{ \App\Support\Format::rupiah($pkg->base_price) }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if ($pkg->attention_count > 0)
                                    <span title="Jemaah perlu perhatian" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 inline-flex items-center gap-1">
                                        <x-icon name="alert-triangle" class="w-3 h-3" /> {{ $pkg->attention_count }}
                                    </span>
                                @endif
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 font-mono">
                                    {{ $pkg->registrations_count }} / {{ $pkg->quota }}
                                </span>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Recent Activity Feed --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-slate-900">Aktivitas Terbaru</h2>
                <a href="{{ route('activity-logs.index') }}" class="text-xs font-semibold text-emerald-600 hover:underline">Lihat semua</a>
            </div>

            @if ($recentActivities->isEmpty())
                <div class="py-8 text-center text-sm text-slate-500">Belum ada aktivitas tercatat.</div>
            @else
                <div class="space-y-3">
                    @foreach ($recentActivities as $log)
                        <div class="text-sm border-l-2 border-emerald-500 pl-3 py-0.5">
                            <div class="text-slate-800 leading-snug">{{ $log->description }}</div>
                            <div class="text-xs text-slate-400 mt-0.5">
                                {{ $log->user?->name ?? 'Sistem' }} • {{ $log->created_at->diffForHumans() }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ====================================================================
         MODAL 1: MONITOR DAFTAR JEMAAH PER PAKET (Highlight Keluarga + Ceklis/Seru)
         ==================================================================== --}}
    <div x-show="monitorOpen" x-cloak class="fixed inset-0 z-40 flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-xs">
        <div @click.away="if (!issueModalOpen) monitorOpen = false"
             class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] flex flex-col overflow-hidden">

            {{-- Header Modal --}}
            <div class="p-4 sm:p-5 border-b border-slate-200 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 truncate" x-text="monitorData ? monitorData.package.name : 'Memuat data paket...'"></h3>
                    <div x-show="monitorData" class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span x-text="monitorData ? ('Berangkat: ' + monitorData.package.departure_date) : ''"></span>
                        <span x-text="monitorData ? ('Jemaah: ' + monitorData.summary.total + ' / ' + monitorData.package.quota) : ''"></span>
                        <a x-show="monitorData" :href="monitorData ? monitorData.package.operations_url : '#'" class="text-emerald-700 font-semibold hover:underline">Buka Operasional Paket →</a>
                    </div>
                </div>
                <button type="button" @click="monitorOpen = false" title="Tutup"
                        class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            {{-- Filter & Petunjuk Interaksi --}}
            <div x-show="monitorData" class="px-4 sm:px-5 py-3 bg-slate-50 border-b border-slate-200 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" @click="filterMode = 'all'"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition"
                                :class="filterMode === 'all' ? 'bg-slate-800 text-white' : 'bg-white border border-slate-300 text-slate-700'">
                            Semua (<span x-text="monitorData ? monitorData.summary.total : 0"></span>)
                        </button>
                        <button type="button" @click="filterMode = 'attention'"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition inline-flex items-center gap-1"
                                :class="filterMode === 'attention' ? 'bg-amber-500 text-white' : 'bg-white border border-slate-300 text-amber-800'">
                            <x-icon name="alert-triangle" class="w-3.5 h-3.5" />
                            <span>Perlu Perhatian (<span x-text="monitorData ? monitorData.summary.attention : 0"></span>)</span>
                        </button>
                        <button type="button" @click="filterMode = 'ready'"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition inline-flex items-center gap-1"
                                :class="filterMode === 'ready' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-300 text-emerald-700'">
                            <x-icon name="check" class="w-3.5 h-3.5" />
                            <span>Siap (<span x-text="monitorData ? monitorData.summary.ready : 0"></span>)</span>
                        </button>
                    </div>
                    <input type="text" x-model="searchTerm" placeholder="Cari nama / NIK / KK..."
                           class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs bg-white sm:w-56">
                </div>

                {{-- Info Highlight Keluarga saat Nama Jemaah Diklik --}}
                <div x-show="familyNote" x-cloak
                     class="p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-800 flex items-center justify-between gap-2">
                    <span class="font-semibold" x-text="familyNote"></span>
                    <button type="button" @click="highlightedKk = ''; highlightedSingleId = null; familyNote = ''"
                            class="text-[11px] font-bold underline shrink-0">Reset</button>
                </div>
                <div x-show="!familyNote" class="text-[11px] text-slate-500">
                    Tips: Klik <strong>Nama Jemaah</strong> untuk menyorot anggota keluarga (No. KK sama). Klik ikon <strong>tanda seru (!)</strong> untuk melihat rincian kekurangan &amp; anomali.
                </div>
            </div>

            {{-- Body List Jemaah --}}
            <div class="flex-1 overflow-y-auto p-4 sm:p-5">
                <div x-show="monitorLoading" class="py-12 text-center text-sm text-slate-500">Memuat daftar jemaah...</div>

                <div x-show="!monitorLoading && monitorData && filteredPilgrims.length === 0" x-cloak class="py-10 text-center text-sm text-slate-500">
                    Tidak ada jemaah yang sesuai filter.
                </div>

                <div x-show="!monitorLoading && filteredPilgrims.length > 0" x-cloak class="space-y-2">
                    <template x-for="(p, idx) in filteredPilgrims" :key="p.id">
                        <div class="p-3 rounded-xl border transition flex items-center justify-between gap-3"
                             :class="isFamilyHighlighted(p)
                                ? 'bg-indigo-50 border-indigo-400 ring-2 ring-indigo-300/70'
                                : 'bg-white border-slate-200 hover:border-slate-300'">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 text-xs font-mono font-bold flex items-center justify-center shrink-0 mt-0.5"
                                      x-text="idx + 1"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <button type="button" @click="toggleFamilyHighlight(p)"
                                                title="Klik untuk menyorot keluarga dengan No. KK sama"
                                                class="font-bold text-sm text-left hover:text-indigo-700 transition cursor-pointer"
                                                :class="isFamilyHighlighted(p) ? 'text-indigo-800 underline' : 'text-slate-900'"
                                                x-text="p.full_name"></button>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold" x-text="p.gender + (p.age !== null ? (' • ' + p.age + ' th') : '')"></span>
                                        <span x-show="p.family_size > 1"
                                              class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold"
                                              x-text="'Keluarga (' + p.family_size + ')'"></span>
                                        <span x-show="p.needs_wheelchair" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Kursi Roda</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5">
                                        <span class="font-mono" x-text="'NIK: ' + p.nik"></span>
                                        <span x-show="p.no_kk" class="font-mono" x-text="'KK: ' + p.no_kk"></span>
                                        <span x-text="'Kamar: ' + p.room_type + (p.room_number ? (' #' + p.room_number) : '')"></span>
                                        <span x-show="p.passport_number" class="font-mono" x-text="'Paspor: ' + p.passport_number"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Indikator Status: Ceklis Hijau atau Tanda Seru (Klik -> Popup Anomali) --}}
                            <div class="flex items-center gap-1.5 shrink-0">
                                <template x-if="p.is_ready">
                                    <span title="Lengkap & Siap Berangkat"
                                          class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 inline-flex items-center justify-center shrink-0">
                                        <x-icon name="check" class="w-5 h-5" />
                                    </span>
                                </template>
                                <template x-if="!p.is_ready">
                                    <button type="button" @click="openIssuePopup(p)"
                                            title="Klik untuk lihat rincian kekurangan & anomali"
                                            class="h-9 px-2.5 rounded-xl bg-amber-100 border border-amber-300 text-amber-900 hover:bg-amber-200 inline-flex items-center gap-1 text-xs font-bold shrink-0 cursor-pointer">
                                        <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                                        <span x-text="p.issues_count"></span>
                                    </button>
                                </template>
                                <a :href="p.detail_url" title="Buka Detail Transaksi"
                                   class="w-9 h-9 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 inline-flex items-center justify-center shrink-0">
                                    <x-icon name="eye" class="w-4 h-4" />
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- ====================================================================
         MODAL 2: POPUP DETAIL KEKURANGAN & ANOMALI JEMAAH
         ==================================================================== --}}
    <div x-show="issueModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70">
        <div @click.away="issueModalOpen = false" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 max-h-[85vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-xs font-bold uppercase text-amber-700 flex items-center gap-1.5">
                        <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                        <span>Catatan &amp; Kekurangan Jemaah</span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mt-0.5" x-text="selectedPilgrim ? selectedPilgrim.full_name : ''"></h3>
                    <div class="text-xs text-slate-500 font-mono" x-text="selectedPilgrim ? (selectedPilgrim.registration_no + ' • NIK: ' + selectedPilgrim.nik) : ''"></div>
                </div>
                <button type="button" @click="issueModalOpen = false" title="Tutup"
                        class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            <div class="space-y-2" x-show="selectedPilgrim">
                <template x-for="(item, i) in (selectedPilgrim ? selectedPilgrim.issues : [])" :key="i">
                    <div class="p-3 rounded-xl border text-xs flex items-start gap-2.5"
                         :class="item.severity === 'danger'
                            ? 'bg-rose-50 border-rose-200 text-rose-800'
                            : (item.severity === 'warning' ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-sky-50 border-sky-200 text-sky-800')">
                        <x-icon name="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5" />
                        <div>
                            <div class="font-bold" x-text="item.category"></div>
                            <div class="mt-0.5" x-text="item.message"></div>
                        </div>
                    </div>
                </template>

                {{-- Info Kesehatan / Catatan Tambahan --}}
                <div x-show="selectedPilgrim && (selectedPilgrim.needs_wheelchair || selectedPilgrim.medical_history || selectedPilgrim.notes)"
                     class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-1">
                    <div class="font-bold text-slate-800">Catatan Khusus Jemaah:</div>
                    <div x-show="selectedPilgrim && selectedPilgrim.needs_wheelchair" class="text-amber-800 font-semibold">• Membutuhkan Kursi Roda</div>
                    <div x-show="selectedPilgrim && selectedPilgrim.medical_history" x-text="'• Riwayat Penyakit: ' + (selectedPilgrim ? selectedPilgrim.medical_history : '')"></div>
                    <div x-show="selectedPilgrim && selectedPilgrim.notes" x-text="'• Catatan: ' + (selectedPilgrim ? selectedPilgrim.notes : '')"></div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100" x-show="selectedPilgrim">
                <button type="button" @click="issueModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Tutup</button>
                <a :href="selectedPilgrim ? selectedPilgrim.pilgrim_url : '#'" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Profil Jemaah</a>
                <a :href="selectedPilgrim ? selectedPilgrim.detail_url : '#'" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Lengkapi Transaksi</a>
            </div>
        </div>
    </div>

    {{-- MODAL POPUP DETAIL TABUNGAN JEMAAH --}}
    <div x-show="savingsModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="savingsModalOpen = false">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden"
             @click.outside="savingsModalOpen = false">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3 bg-indigo-50/60">
                <div class="min-w-0">
                    <h3 class="font-bold text-slate-900">Detail Saldo Tabungan Jemaah</h3>
                    <p class="text-xs text-slate-500">
                        Total saldo mengendap: <strong class="font-mono text-indigo-700">{{ \App\Support\Format::rupiah($stats['total_savings']) }}</strong>
                        ({{ number_format($stats['saving_pilgrims_count'], 0, ',', '.') }} jemaah)
                    </p>
                </div>
                <button type="button" @click="savingsModalOpen = false" title="Tutup"
                        class="w-9 h-9 rounded-xl border border-slate-200 bg-white text-slate-500 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                @if ($savingPilgrims->isEmpty())
                    <div class="py-10 text-center text-sm text-slate-500">
                        Belum ada jemaah dengan saldo tabungan aktif.
                    </div>
                @else
                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                        @foreach ($savingPilgrims as $sp)
                            <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 text-sm truncate">{{ $sp->full_name }}</div>
                                    <div class="font-mono text-[11px] text-slate-500">
                                        NIK: {{ $sp->nik }}@if($sp->phone) • {{ $sp->phone }}@endif
                                    </div>
                                </div>
                                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                    <span class="font-mono font-bold text-sm text-indigo-700">{{ \App\Support\Format::rupiah($sp->savings_balance) }}</span>
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('pilgrims.show', $sp) }}" title="Profil & Mutasi Tabungan"
                                           class="w-8 h-8 rounded-lg border border-slate-200 text-slate-700 inline-flex items-center justify-center hover:bg-slate-100 shrink-0">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>
                                        <a href="{{ route('payments.create', ['pilgrim_id' => $sp->id]) }}" title="Setor Tabungan via Kwitansi"
                                           class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 inline-flex items-center justify-center hover:bg-indigo-100 shrink-0">
                                            <x-icon name="wallet" class="w-4 h-4" />
                                        </a>
                                        @php $activeReg = $sp->registrations->first(); @endphp
                                        @if ($activeReg)
                                            <a href="{{ route('registrations.show', $activeReg) }}" title="Lihat Paket Aktif"
                                               class="px-2.5 h-8 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold inline-flex items-center justify-center hover:bg-emerald-100 shrink-0 max-w-[180px] truncate">
                                                {{ strtoupper((string) ($activeReg->package?->type ?? 'UMROH')) }} • {{ $activeReg->package?->name ?? 'Paket Aktif' }}
                                            </a>
                                        @else
                                            <a href="{{ route('registrations.create', ['pilgrim_id' => $sp->id]) }}" title="Pilih Paket & Gunakan Tabungan"
                                               class="px-2.5 h-8 rounded-lg bg-emerald-600 text-white text-xs font-semibold inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                                                Pilih Paket
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="px-5 py-3 border-t border-slate-100 flex items-center justify-end gap-2 bg-slate-50/50">
                <a href="{{ route('payments.create') }}" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">Setor via Kwitansi</a>
                <button type="button" @click="savingsModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Tutup</button>
            </div>
        </div>
    </div>

    {{-- MODAL POPUP RINGKASAN 360° JEMAAH (HASIL PENCARIAN CEPAT NIK) --}}
    <div x-show="quickModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="quickModalOpen = false">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden"
             @click.outside="quickModalOpen = false">
            {{-- Header Popup --}}
            <div class="px-5 py-4 border-b border-slate-200 flex items-start justify-between gap-3 bg-slate-50/70">
                <div class="min-w-0">
                    <template x-if="quickData && quickData.pilgrim">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-bold text-slate-900 text-base truncate" x-text="quickData.pilgrim.full_name"></h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                      :class="quickData.pilgrim.vaccine_status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : (quickData.pilgrim.vaccine_status === 'expired' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700')"
                                      x-text="'Vaksin: ' + (quickData.pilgrim.vaccine_status || 'belum').toUpperCase()"></span>
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500 font-mono flex flex-wrap gap-x-2">
                                <span x-text="'NIK: ' + quickData.pilgrim.nik"></span>
                                <span x-show="quickData.pilgrim.no_kk" x-text="'• KK: ' + quickData.pilgrim.no_kk"></span>
                                <span x-text="'• ' + quickData.pilgrim.gender + (quickData.pilgrim.age !== null ? (' (' + quickData.pilgrim.age + ' th)') : '')"></span>
                            </div>
                        </div>
                    </template>
                    <template x-if="quickLoading">
                        <h3 class="font-bold text-slate-700 text-sm">Memuat ringkasan jemaah...</h3>
                    </template>
                </div>
                <button type="button" @click="quickModalOpen = false" title="Tutup"
                        class="w-9 h-9 rounded-xl border border-slate-200 bg-white text-slate-500 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            {{-- Body Popup --}}
            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                <div x-show="quickLoading" class="py-12 text-center text-sm text-slate-500">
                    Mengambil data lengkap jemaah...
                </div>

                <template x-if="!quickLoading && quickData && quickData.pilgrim">
                    <div class="space-y-4">
                        {{-- 1. Ringkasan Identitas, Paspor & Saldo Tabungan --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                                <div class="text-[11px] font-semibold uppercase text-slate-400">Kontak &amp; Alamat</div>
                                <div class="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
                                    <span x-text="quickData.pilgrim.phone || 'Belum ada No. HP'"></span>
                                    <a x-show="quickData.pilgrim.wa_url" :href="quickData.pilgrim.wa_url" target="_blank" title="Chat WhatsApp"
                                       class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-semibold hover:bg-emerald-700">WA</a>
                                </div>
                                <div class="text-[11px] text-slate-500 line-clamp-2" x-text="quickData.pilgrim.address || '-'"></div>
                                <a x-show="quickData.pilgrim.ktp_photo_url" :href="quickData.pilgrim.ktp_photo_url" target="_blank"
                                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:underline pt-0.5">
                                    <x-icon name="image" class="w-3 h-3" /> Lihat Foto KTP
                                </a>
                            </div>

                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                                <div class="text-[11px] font-semibold uppercase text-slate-400">Paspor Aktif</div>
                                <template x-if="quickData.passport">
                                    <div>
                                        <div class="font-mono font-bold text-sm text-emerald-700" x-text="quickData.passport.number"></div>
                                        <div class="text-[11px] text-slate-500" x-text="'Exp: ' + (quickData.passport.expiry_date || '-')"></div>
                                        <div x-show="quickData.passport.issuing_office" class="text-[11px] text-slate-400 truncate" x-text="quickData.passport.issuing_office"></div>
                                    </div>
                                </template>
                                <template x-if="!quickData.passport">
                                    <div class="text-xs text-slate-400 italic">Belum ada paspor aktif</div>
                                </template>
                            </div>

                            <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-1">
                                <div class="text-[11px] font-semibold uppercase text-indigo-600">Saldo Tabungan Umroh</div>
                                <div class="font-mono font-bold text-lg text-indigo-700" x-text="quickData.pilgrim.savings_balance_fmt"></div>
                                <div class="text-[11px] text-slate-500" x-text="quickData.recent_savings.length > 0 ? (quickData.recent_savings.length + ' mutasi terakhir tercatat') : 'Belum ada mutasi tabungan'"></div>
                            </div>
                        </div>

                        {{-- Anggota Keluarga Se-KK (Bisa Diklik untuk Langsung Lihat Ringkasannya) --}}
                        <div x-show="quickData.family && quickData.family.length > 0" class="p-3 rounded-xl bg-amber-50/60 border border-amber-200 space-y-1.5">
                            <div class="text-[11px] font-bold text-amber-900">Anggota Keluarga Se-KK (Klik untuk cek cepat):</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="fm in quickData.family" :key="'fm-' + fm.id">
                                    <button type="button" @click="openPilgrimSummary(fm.summary_url)"
                                            class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 text-xs font-semibold text-slate-800 hover:bg-amber-100 transition cursor-pointer">
                                        <span x-text="fm.full_name"></span>
                                        <span class="font-mono text-[10px] text-slate-400 ml-1" x-text="fm.nik"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- 2. Daftar Paket & Status Transaksi --}}
                        <div class="space-y-2.5">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Riwayat &amp; Paket Keberangkatan</div>
                            <template x-if="quickData.registrations.length === 0">
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-500 text-center">
                                    Jemaah ini belum terdaftar pada paket keberangkatan mana pun.
                                </div>
                            </template>
                            <template x-for="reg in quickData.registrations" :key="'qreg-' + reg.id">
                                <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-3">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-sky-100 text-sky-800"
                                                      x-text="reg.package_type"></span>
                                                <span class="font-bold text-sm text-slate-900" x-text="reg.package_name"></span>
                                                <span class="font-mono text-[11px] text-slate-400" x-text="reg.registration_no"></span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                                      :class="reg.remaining_balance <= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                                      x-text="reg.remaining_balance <= 0 ? 'LUNAS' : 'BELUM LUNAS'"></span>
                                            </div>
                                            <div class="text-xs text-slate-500 mt-0.5"
                                                 x-text="'Berangkat: ' + reg.departure_date + ' • Kamar: ' + reg.room_type + (reg.room_number ? (' (' + reg.room_number + ')') : '') + ' • Perlengkapan: ' + reg.equipment_status"></div>
                                        </div>
                                        <a :href="reg.detail_url"
                                           class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 shrink-0 text-center">
                                            Detail Transaksi
                                        </a>
                                    </div>

                                    {{-- Ringkasan Tagihan --}}
                                    <div class="grid grid-cols-3 gap-2 text-xs">
                                        <div class="p-2 rounded-lg bg-slate-50 border border-slate-100">
                                            <div class="text-[10px] text-slate-400">Total Tagihan</div>
                                            <div class="font-mono font-bold text-slate-800" x-text="reg.total_price_fmt"></div>
                                        </div>
                                        <div class="p-2 rounded-lg bg-emerald-50/60 border border-emerald-100">
                                            <div class="text-[10px] text-emerald-700">Sudah Dibayar</div>
                                            <div class="font-mono font-bold text-emerald-700" x-text="reg.total_paid_fmt"></div>
                                        </div>
                                        <div class="p-2 rounded-lg border"
                                             :class="reg.remaining_balance > 0 ? 'bg-amber-50/70 border-amber-200' : 'bg-slate-50 border-slate-100'">
                                            <div class="text-[10px] text-slate-500">Sisa Kurangan</div>
                                            <div class="font-mono font-bold" :class="reg.remaining_balance > 0 ? 'text-amber-700' : 'text-emerald-700'" x-text="reg.remaining_balance_fmt"></div>
                                        </div>
                                    </div>

                                    {{-- Ringkasan Dokumen --}}
                                    <div x-show="reg.docs_total > 0" class="space-y-1.5">
                                        <div class="text-[11px] font-semibold text-slate-600" x-text="'Dokumen Persyaratan (' + reg.docs_done + '/' + reg.docs_total + ' selesai):'"></div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="(d, idx) in reg.docs" :key="'doc-' + reg.id + '-' + idx">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-medium border"
                                                      :class="d.has_mismatch ? 'bg-rose-50 border-rose-200 text-rose-800' : (d.is_submitted ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800')">
                                                    <span x-text="d.name"></span>
                                                    <a x-show="d.file_url" :href="d.file_url" target="_blank" title="Lihat File" class="underline font-bold">Lihat</a>
                                                </span>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Daftar Catatan / Anomali --}}
                                    <div x-show="reg.issues && reg.issues.length > 0" class="space-y-1 pt-1 border-t border-slate-100">
                                        <template x-for="(iss, iIdx) in reg.issues" :key="'iss-' + reg.id + '-' + iIdx">
                                            <div class="text-[11px] flex items-start gap-1.5"
                                                 :class="iss.severity === 'danger' ? 'text-rose-700' : (iss.severity === 'warning' ? 'text-amber-700' : 'text-sky-700')">
                                                <x-icon name="alert-triangle" class="w-3.5 h-3.5 shrink-0 mt-0.5" />
                                                <span><strong x-text="iss.category + ':'"></strong> <span x-text="iss.message"></span></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- 3. Mutasi Tabungan Terakhir --}}
                        <div x-show="quickData.recent_savings && quickData.recent_savings.length > 0" class="space-y-2">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Mutasi Tabungan Terakhir</div>
                            <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 text-xs">
                                <template x-for="(sv, sIdx) in quickData.recent_savings" :key="'sv-' + sIdx">
                                    <div class="px-3.5 py-2 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-medium text-slate-800 truncate" x-text="sv.description"></div>
                                            <div class="text-[10px] text-slate-400" x-text="sv.date"></div>
                                        </div>
                                        <div class="text-right font-mono shrink-0">
                                            <div class="font-bold" :class="sv.type === 'deposit' ? 'text-emerald-700' : 'text-rose-600'"
                                                 x-text="(sv.type === 'deposit' ? '+ ' : '- ') + sv.amount_fmt"></div>
                                            <div class="text-[10px] text-slate-400" x-text="'Saldo: ' + sv.balance_after_fmt"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Footer Aksi Cepat --}}
            <div class="px-5 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70" x-show="quickData && quickData.pilgrim">
                <div class="flex flex-wrap items-center gap-2">
                    <a :href="quickData ? quickData.pilgrim.payment_url : '#'"
                       class="px-3.5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                        Terima Pembayaran (Kwitansi)
                    </a>
                    <a x-show="quickData && !quickData.registrations.some(r => r.status === 'active')"
                       :href="quickData ? quickData.pilgrim.register_url : '#'"
                       class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                        Daftarkan ke Paket
                    </a>
                    <template x-if="quickData && quickData.registrations.find(r => r.status === 'active')">
                        <span class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold"
                              x-text="quickData.registrations.find(r => r.status === 'active').package_type + ' • ' + quickData.registrations.find(r => r.status === 'active').package_name"></span>
                    </template>
                    <a :href="quickData ? quickData.pilgrim.profile_url : '#'"
                       class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                        Profil Lengkap
                    </a>
                </div>
                <button type="button" @click="quickModalOpen = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
