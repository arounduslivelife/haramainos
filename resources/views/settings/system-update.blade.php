@extends('layouts.app')

@section('title', 'Pembaruan Sistem')
@section('page_title', 'Pembaruan Sistem')

@section('content')
<div class="space-y-5 max-w-4xl mx-auto"
     x-data="{
        status: @js($updateStatus),
        checking: false,
        updating: false,
        hasUpdate: {{ ($updateStatus['pending_migrations_count'] ?? 0) > 0 ? 'true' : 'false' }},
        behindCount: 0,
        changelog: [],
        steps: [],
        feedback: '',
        feedbackOk: true,

        async checkUpdate() {
            this.checking = true;
            this.feedback = '';
            this.steps = [];
            try {
                const res = await fetch('{{ route('settings.system-update.check') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    }
                });
                const data = await res.json();
                this.feedbackOk = !!data.ok;
                this.feedback = data.message || 'Pemeriksaan selesai.';
                this.hasUpdate = !!data.has_update;
                this.behindCount = Number(data.behind_count || 0);
                this.changelog = Array.isArray(data.changelog) ? data.changelog : [];
                if (data.status) this.status = data.status;
            } catch (e) {
                this.feedbackOk = false;
                this.feedback = 'Gagal menghubungi server pembaruan. Coba beberapa saat lagi.';
            } finally {
                this.checking = false;
            }
        },

        async applyUpdate() {
            if (!confirm('Jalankan pembaruan sistem HaramainOS sekarang? Sistem akan mengunduh versi terbaru dan menyesuaikan struktur database secara otomatis tanpa menghapus data Anda.')) {
                return;
            }
            this.updating = true;
            this.feedback = '';
            this.steps = [];
            try {
                const res = await fetch('{{ route('settings.system-update.apply') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    }
                });
                const data = await res.json();
                this.feedbackOk = !!data.ok;
                this.feedback = data.message || 'Pembaruan selesai.';
                this.steps = Array.isArray(data.steps) ? data.steps : [];
                if (data.status) this.status = data.status;
                if (data.ok) {
                    this.hasUpdate = false;
                    this.behindCount = 0;
                    this.changelog = [];
                }
            } catch (e) {
                this.feedbackOk = false;
                this.feedback = 'Terjadi gangguan jaringan saat menjalankan pembaruan.';
            } finally {
                this.updating = false;
            }
        }
     }">

    {{-- Hero Card Pembaruan Sistem --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                    <x-icon name="refresh" class="w-6 h-6" ::class="(checking || updating) ? 'animate-spin' : ''" />
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="font-bold text-slate-900 text-base sm:text-lg">Pembaruan Sistem HaramainOS</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono bg-emerald-50 text-emerald-700 border border-emerald-200"
                              x-text="'v' + status.version"></span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Periksa dan terapkan rilis fitur terbaru sekaligus penyesuaian struktur database otomatis tanpa menghapus data operasional.
                    </p>
                </div>
            </div>
        </div>

        {{-- Tombol Aksi Utama (Full-width stack di smartphone portrait, sejajar di desktop) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <button type="button" @click="checkUpdate()" :disabled="checking || updating"
                    class="w-full py-3 px-4 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 disabled:opacity-50 inline-flex items-center justify-center gap-2 cursor-pointer transition">
                <x-icon name="refresh" class="w-4 h-4 shrink-0" ::class="checking ? 'animate-spin' : ''" />
                <span x-text="checking ? 'Memeriksa Pembaruan...' : 'Periksa Pembaruan'"></span>
            </button>
            <button type="button" @click="applyUpdate()" :disabled="checking || updating"
                    class="w-full py-3 px-4 rounded-xl text-white text-sm font-semibold disabled:opacity-50 inline-flex items-center justify-center gap-2 cursor-pointer transition shadow-xs"
                    :class="hasUpdate ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-800 hover:bg-slate-900'">
                <x-icon name="download" class="w-4 h-4 shrink-0" />
                <span x-text="updating ? 'Memperbarui Sistem...' : 'Perbarui Aplikasi & Database'"></span>
            </button>
        </div>

        {{-- 3 Kartu Status --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                <div class="text-[11px] font-semibold uppercase text-slate-400">Versi Aplikasi</div>
                <div class="font-bold text-slate-900 font-mono text-sm" x-text="'v' + status.version + ' (' + status.build_code + ')'"></div>
                <div class="text-[11px] text-slate-500" x-text="'Build: ' + (status.build_date || '-')"></div>
            </div>
            <div class="p-4 rounded-xl border space-y-1"
                 :class="status.pending_migrations_count > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50/60 border-emerald-200'">
                <div class="text-[11px] font-semibold uppercase" :class="status.pending_migrations_count > 0 ? 'text-amber-700' : 'text-emerald-700'">Struktur Database</div>
                <div class="font-bold text-sm"
                     :class="status.pending_migrations_count > 0 ? 'text-amber-800' : 'text-emerald-800'"
                     x-text="status.pending_migrations_count > 0 ? (status.pending_migrations_count + ' Penyesuaian Tertunda') : 'Tersinkron & Terbaru'"></div>
                <div class="text-[11px] text-slate-500">Otomatis disesuaikan saat update</div>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                <div class="text-[11px] font-semibold uppercase text-slate-400">Riwayat Pembaruan</div>
                <div class="text-slate-700" x-text="'Dicek: ' + (status.last_checked_at || 'Belum pernah')"></div>
                <div class="text-slate-500" x-text="'Update: ' + (status.last_updated_at || 'Belum pernah')"></div>
            </div>
        </div>

        {{-- Banner Status Hasil Cek / Update --}}
        <div x-show="feedback" x-cloak class="p-4 rounded-xl border text-xs sm:text-sm font-medium flex items-start gap-2.5"
             :class="feedbackOk ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'">
            <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5" />
            <span x-text="feedback"></span>
        </div>

        {{-- Catatan Pembaruan Tersedia --}}
        <div x-show="changelog.length > 0" x-cloak class="p-4 rounded-xl bg-sky-50/70 border border-sky-200 space-y-2.5">
            <div class="text-xs font-bold text-sky-900">Ringkasan Pembaruan yang Tersedia (<span x-text="changelog.length"></span>):</div>
            <div class="divide-y divide-sky-200/70 text-xs">
                <template x-for="(item, idx) in changelog" :key="'chg-' + idx">
                    <div class="py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-1 sm:gap-3">
                        <span class="text-slate-800 font-medium" x-text="item.summary"></span>
                        <span class="font-mono text-[11px] text-slate-500 shrink-0" x-text="item.date + ' • ' + item.code"></span>
                    </div>
                </template>
            </div>
        </div>

        {{-- Hasil Langkah-Demi-Langkah Proses Pembaruan --}}
        <div x-show="steps.length > 0" x-cloak class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
            <div class="text-xs font-bold text-slate-800">Rincian Proses Pembaruan:</div>
            <div class="space-y-2 text-xs">
                <template x-for="(st, sIdx) in steps" :key="'step-' + sIdx">
                    <div class="flex items-start gap-2.5 p-3 rounded-xl bg-white border border-slate-200">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 mt-0.5"
                              :class="st.status === 'done' ? 'bg-emerald-100 text-emerald-800' : (st.status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600')"
                              x-text="st.status === 'done' ? 'Selesai' : (st.status === 'failed' ? 'Gagal' : 'Lewati')"></span>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-800" x-text="st.title"></div>
                            <div class="text-slate-500 mt-0.5 break-words" x-text="st.detail"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Info Keamanan Data --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs flex items-start gap-3">
        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
            <x-icon name="info" class="w-4 h-4" />
        </div>
        <div class="text-xs text-slate-600 space-y-1">
            <div class="font-bold text-slate-800">Aman untuk Data Operasional Anda</div>
            <p class="leading-relaxed">Proses pembaruan hanya memperbarui kode aplikasi dan menambahkan penyesuaian struktur database baru bila diperlukan. Seluruh data jemaah, paspor, kwitansi, tabungan, kas, dan foto dokumen tetap aman dan tidak terhapus.</p>
        </div>
    </div>
</div>
@endsection

