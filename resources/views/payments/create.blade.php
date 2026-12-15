@extends('layouts.app')

@section('title', 'Buat Kwitansi Baru')
@section('page_title', 'Buat Kwitansi Pembayaran / Tabungan')

@section('header_actions')
    <a href="{{ route('payments.index') }}" title="Kembali ke Daftar Kwitansi"
       class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
        <x-icon name="arrow-left" class="w-4 h-4" />
    </a>
@endsection

@section('content')
<form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data"
      class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start"
      x-data="{
        pilgrimsMap: @js($pilgrimsJson),
        payerName: @js(old('payer_name', $initialPayer)),
        rows: @js($initialRows),

        addRow() {
            this.rows.push({ pilgrim_id: '', allocation: 'savings', amount: '', notes: '' });
        },
        removeRow(idx) {
            if (this.rows.length > 1) this.rows.splice(idx, 1);
        },
        onPilgrimChange(row) {
            const p = this.pilgrimsMap[row.pilgrim_id];
            if (!p) {
                row.allocation = 'savings';
                return;
            }
            if (!this.payerName) {
                this.payerName = p.full_name;
            }
            if (p.active_regs && p.active_regs.length > 0) {
                row.allocation = 'reg:' + p.active_regs[0].id;
            } else {
                row.allocation = 'savings';
            }
        },
        pilgrimRegs(pilgrimId) {
            const p = this.pilgrimsMap[pilgrimId];
            return (p && p.active_regs) ? p.active_regs : [];
        },
        parseNum(v) {
            return Number(String(v || '0').replace(/\D/g, '') || 0);
        },
        get packageTotal() {
            return this.rows.reduce((s, r) => s + (String(r.allocation).startsWith('reg:') ? this.parseNum(r.amount) : 0), 0);
        },
        get savingsTotal() {
            return this.rows.reduce((s, r) => s + (r.allocation === 'savings' ? this.parseNum(r.amount) : 0), 0);
        },
        get grandTotal() {
            return this.packageTotal + this.savingsTotal;
        },
        formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }
      }">
    @csrf

    {{-- KOLOM KIRI: Info Pembayar & Daftar Jemaah yang Dibayarkan --}}
    <div class="xl:col-span-2 space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
            <div>
                <h2 class="font-bold text-slate-900">1. Informasi Pembayar &amp; Penerimaan Kas</h2>
                <p class="text-xs text-slate-500">Pembayar boleh orang lain selain jemaah (keluarga, ketua rombongan, atau perwakilan). Ketik nama pembayar sesuai yang menyerahkan uang.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Diterima Dari (Nama Pembayar) *</label>
                    <input type="text" name="payer_name" x-model="payerName" required placeholder="Contoh: Bpk. H. Ahmad (Ayah / Perwakilan Keluarga)"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Kwitansi *</label>
                    <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Masuk ke Kas / Bank *</label>
                    <select name="payment_method_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        @foreach ($paymentMethods as $pm)
                            <option value="{{ $pm->id }}" @selected((string) old('payment_method_id') === (string) $pm->id)>{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bukti Transfer / Setoran <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="file" name="proof_photo" accept="image/*" class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-200 file:text-slate-700">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Umum Kwitansi <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: DP sekeluarga / titipan tahap 1"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900">2. Rincian Jemaah yang Dibayarkan</h2>
                    <p class="text-xs text-slate-500">Bisa menambahkan lebih dari 1 jemaah dalam 1 kwitansi. Jemaah yang belum memilih paket otomatis masuk ke <strong>Tabungan Jemaah</strong>.</p>
                </div>
                <button type="button" @click="addRow()"
                        class="px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold hover:bg-emerald-100 inline-flex items-center gap-1.5 shrink-0">
                    <x-icon name="plus" class="w-3.5 h-3.5" />
                    <span>Tambah Jemaah</span>
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(row, idx) in rows" :key="idx">
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-600" x-text="'Jemaah #' + (idx + 1)"></span>
                            <button type="button" x-show="rows.length > 1" @click="removeRow(idx)" title="Hapus Baris"
                                    class="w-7 h-7 rounded-lg text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center shrink-0">
                                <x-icon name="trash" class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-5">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Pilih Jemaah *</label>
                                <select :name="'items[' + idx + '][pilgrim_id]'" x-model="row.pilgrim_id" @change="onPilgrimChange(row)" required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white font-medium">
                                    <option value="">-- Pilih Nama Jemaah --</option>
                                    @foreach ($pilgrims as $p)
                                        <option value="{{ $p->id }}">{{ $p->full_name }} ({{ $p->nik }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Alokasi Pembayaran *</label>
                                <select :name="'items[' + idx + '][allocation]'" x-model="row.allocation" required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white font-semibold">
                                    <template x-for="reg in pilgrimRegs(row.pilgrim_id)" :key="reg.id">
                                        <option :value="'reg:' + reg.id" x-text="'Paket: ' + reg.package_name + ' (Sisa ' + formatRp(reg.remaining_balance) + ')'"></option>
                                    </template>
                                    <option value="savings">Tabungan Jemaah (Belum Pilih Paket)</option>
                                </select>
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nominal (Rp) *</label>
                                <input type="text" :name="'items[' + idx + '][amount]'" x-model="row.amount"
                                       @input="row.amount = window.formatRupiahInput($event.target.value)"
                                       required inputmode="numeric" placeholder="5.000.000"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono font-bold bg-white">
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-[11px]" x-show="row.pilgrim_id">
                            <span x-show="row.allocation === 'savings'" class="text-indigo-700 font-semibold inline-flex items-center gap-1">
                                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                                <span>Otomatis masuk ke Tabungan Jemaah (Saldo saat ini: <strong x-text="formatRp(pilgrimsMap[row.pilgrim_id]?.savings_balance || 0)"></strong>)</span>
                            </span>
                            <span x-show="String(row.allocation).startsWith('reg:')" class="text-emerald-700 font-semibold inline-flex items-center gap-1">
                                <x-icon name="check" class="w-3.5 h-3.5 shrink-0" />
                                <span>Otomatis memotong sisa tagihan paket terpilih</span>
                            </span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- KOLOM KANAN STICKY: Ringkasan Total Kwitansi --}}
    <div class="xl:col-span-1 xl:sticky xl:top-20 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <h3 class="font-bold text-slate-900 text-base border-b border-slate-100 pb-3">Ringkasan Kwitansi</h3>

            <div class="text-xs space-y-1">
                <div class="text-slate-400 uppercase font-semibold text-[10px]">Diterima Dari</div>
                <div class="font-bold text-slate-900 text-sm" x-text="payerName || 'Belum diisi'"></div>
                <div class="text-slate-500" x-text="'Jumlah baris jemaah: ' + rows.length + ' orang'"></div>
            </div>

            <div class="p-4 rounded-xl bg-slate-900 text-white space-y-2 text-xs">
                <div class="flex justify-between text-emerald-300" x-show="packageTotal > 0">
                    <span>Pembayaran Paket</span>
                    <span class="font-mono font-semibold" x-text="formatRp(packageTotal)"></span>
                </div>
                <div class="flex justify-between text-indigo-300" x-show="savingsTotal > 0">
                    <span>Masuk Tabungan Jemaah</span>
                    <span class="font-mono font-semibold" x-text="formatRp(savingsTotal)"></span>
                </div>
                <div class="pt-2 border-t border-slate-700 flex justify-between items-center">
                    <span class="font-bold text-sm">Total Diterima</span>
                    <span class="font-mono font-bold text-emerald-400 text-lg" x-text="formatRp(grandTotal)"></span>
                </div>
            </div>

            <div class="space-y-2">
                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                    Simpan &amp; Terbitkan Kwitansi
                </button>
                <a href="{{ route('payments.index') }}" class="block w-full text-center py-2.5 px-4 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>
@endsection
