@extends('layouts.app')

@section('title', 'Input Jurnal & Biaya Kantor')
@section('page_title', 'Input Jurnal Umum & Biaya Kantor')

@section('header_actions')
    <a href="{{ route('journals.index') }}" title="Kembali ke Daftar Jurnal"
       class="w-10 h-10 shrink-0 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50">
        <x-icon name="arrow-left" class="w-4 h-4" />
    </a>
@endsection

@section('content')
<div class="space-y-5" x-data="{ activeTab: @js($tab) }">
    {{-- Tab Mode --}}
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        <button type="button" @click="activeTab = 'general_expense'"
                class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition"
                :class="activeTab === 'general_expense' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'">
            Biaya Umum Kantor
        </button>
        <button type="button" @click="activeTab = 'opening_balance'"
                class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition"
                :class="activeTab === 'opening_balance' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'">
            Kas Awal / Setor Modal
        </button>
        <button type="button" @click="activeTab = 'transfer'"
                class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition"
                :class="activeTab === 'transfer' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'">
            Pindah Dana (Mutasi Kas/Bank)
        </button>
        <button type="button" @click="activeTab = 'manual'"
                class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition"
                :class="activeTab === 'manual' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'">
            Jurnal Umum Manual (Debit/Kredit)
        </button>
    </div>

    {{-- TAB 1: BIAYA UMUM KANTOR --}}
    <form x-show="activeTab === 'general_expense'" x-cloak method="POST" action="{{ route('journals.store.general-expense') }}"
          class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        @csrf
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
            <div>
                <h2 class="font-bold text-slate-900">Catat Biaya Umum / Operasional Kantor</h2>
                <p class="text-xs text-slate-500">Untuk pengeluaran di luar biaya paket, seperti listrik kantor, internet, air, ATK, sewa kantor, gaji, atau promosi.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
                    <input type="date" name="entry_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal (Rp) *</label>
                    <input type="text" name="amount" data-rupiah required placeholder="750.000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Beban (COA) *</label>
                    <select name="expense_coa_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        @foreach ($operationalExpenseCoas as $coa)
                            <option value="{{ $coa->id }}" @selected($coa->code === '5202')>{{ $coa->code }} — {{ $coa->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Dibayar dari Kas / Bank *</label>
                    <select name="payment_method_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        @foreach ($paymentMethods as $pm)
                            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Pengeluaran *</label>
                    <input type="text" name="description" required placeholder="Contoh: Bayar tagihan listrik & internet kantor bulan ini"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </div>
        <div class="xl:col-span-1 xl:sticky xl:top-20 bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <h3 class="font-bold text-slate-900 text-sm">Jurnal Otomatis</h3>
            <p class="text-xs text-slate-600">Sistem otomatis menjurnal <strong>Debit Akun Beban</strong> dan <strong>Kredit Kas / Bank</strong> yang dipilih.</p>
            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                Simpan Biaya Umum
            </button>
        </div>
    </form>

    {{-- TAB 2: KAS AWAL / SETOR MODAL --}}
    <form x-show="activeTab === 'opening_balance'" x-cloak method="POST" action="{{ route('journals.store.opening-balance') }}"
          class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        @csrf
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
            <div>
                <h2 class="font-bold text-slate-900">Input Kas Awal / Setor Modal</h2>
                <p class="text-xs text-slate-500">Digunakan saat pertama kali mulai memakai aplikasi agar saldo Kas Tunai dan Rekening Bank sesuai dengan kondisi riil.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
                    <input type="date" name="entry_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Saldo Awal / Modal (Rp) *</label>
                    <input type="text" name="amount" data-rupiah required placeholder="100.000.000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold font-mono text-emerald-700">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Masuk ke Kas / Bank *</label>
                    <select name="payment_method_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        @foreach ($paymentMethods as $pm)
                            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan *</label>
                    <input type="text" name="description" required value="Saldo Awal Kas / Modal Awal" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </div>
        <div class="xl:col-span-1 xl:sticky xl:top-20 bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <h3 class="font-bold text-slate-900 text-sm">Jurnal Otomatis</h3>
            <p class="text-xs text-slate-600">Sistem otomatis menjurnal <strong>Debit Kas / Bank</strong> dan <strong>Kredit 3101 — Modal Awal</strong>.</p>
            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                Simpan Kas Awal / Modal
            </button>
        </div>
    </form>

    {{-- TAB 3: PINDAH DANA / MUTASI KAS-BANK --}}
    <form x-show="activeTab === 'transfer'" x-cloak method="POST" action="{{ route('journals.store.transfer') }}"
          class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        @csrf
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
            <div>
                <h2 class="font-bold text-slate-900">Pindah Dana Antar Kas / Bank</h2>
                <p class="text-xs text-slate-500">Contoh: Tarik tunai dari Bank BRI ke Kas Tunai kantor, atau setor uang tunai ke Bank BSI.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Dari Kas / Bank (Sumber) *</label>
                    <select name="from_payment_method_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        @foreach ($paymentMethods as $pm)
                            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ke Kas / Bank (Tujuan) *</label>
                    <select name="to_payment_method_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        @foreach ($paymentMethods as $idx => $pm)
                            <option value="{{ $pm->id }}" @selected($idx === 1)>{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
                    <input type="date" name="entry_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal (Rp) *</label>
                    <input type="text" name="amount" data-rupiah required placeholder="10.000.000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan *</label>
                    <input type="text" name="description" required placeholder="Contoh: Tarik tunai operasional kantor" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </div>
        <div class="xl:col-span-1 xl:sticky xl:top-20 bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <h3 class="font-bold text-slate-900 text-sm">Jurnal Otomatis</h3>
            <p class="text-xs text-slate-600">Sistem otomatis menjurnal <strong>Debit Kas/Bank Tujuan</strong> dan <strong>Kredit Kas/Bank Sumber</strong>.</p>
            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                Simpan Mutasi Dana
            </button>
        </div>
    </form>

    {{-- TAB 4: JURNAL UMUM MANUAL (DEBIT / KREDIT) --}}
    <form x-show="activeTab === 'manual'" x-cloak method="POST" action="{{ route('journals.store.manual') }}"
          class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start"
          x-data="{
            lines: [
                { coa_id: '', debit: '', credit: '', memo: '' },
                { coa_id: '', debit: '', credit: '', memo: '' }
            ],
            addLine() {
                this.lines.push({ coa_id: '', debit: '', credit: '', memo: '' });
            },
            removeLine(idx) {
                if (this.lines.length > 2) this.lines.splice(idx, 1);
            },
            parseNum(v) {
                return Number(String(v || '0').replace(/\D/g, '') || 0);
            },
            get totalDebit() {
                return this.lines.reduce((s, l) => s + this.parseNum(l.debit), 0);
            },
            get totalCredit() {
                return this.lines.reduce((s, l) => s + this.parseNum(l.credit), 0);
            },
            get isBalanced() {
                return this.totalDebit > 0 && this.totalDebit === this.totalCredit;
            },
            formatRp(n) {
                return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
            }
          }">
        @csrf
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900">Jurnal Umum Manual (Double-Entry)</h2>
                    <p class="text-xs text-slate-500">Pilih akun COA bebas untuk penyesuaian akuntansi. Total Debit wajib sama dengan Total Kredit.</p>
                </div>
                <button type="button" @click="addLine()" title="Tambah Baris Jurnal"
                        class="w-9 h-9 shrink-0 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center hover:bg-emerald-100">
                    <x-icon name="plus" class="w-4 h-4" />
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Jurnal *</label>
                    <input type="date" name="entry_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Jurnal *</label>
                    <input type="text" name="description" required placeholder="Contoh: Jurnal penyesuaian saldo awal / koreksi" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>

            <div class="space-y-2.5">
                <template x-for="(line, idx) in lines" :key="idx">
                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/50 grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                        <div class="md:col-span-5">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Akun COA *</label>
                            <select :name="'lines[' + idx + '][coa_id]'" x-model="line.coa_id" required
                                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                                <option value="">-- Pilih Akun --</option>
                                @foreach ($allPostableCoas as $coa)
                                    <option value="{{ $coa->id }}">{{ $coa->code }} — {{ $coa->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-semibold text-emerald-700 mb-1">Debit (Rp)</label>
                            <input type="text" :name="'lines[' + idx + '][debit]'" x-model="line.debit" inputmode="numeric"
                                   @input="line.debit = window.formatRupiahInput($event.target.value); if (line.debit) line.credit = ''"
                                   placeholder="0" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono font-bold bg-white">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-semibold text-rose-600 mb-1">Kredit (Rp)</label>
                            <input type="text" :name="'lines[' + idx + '][credit]'" x-model="line.credit" inputmode="numeric"
                                   @input="line.credit = window.formatRupiahInput($event.target.value); if (line.credit) line.debit = ''"
                                   placeholder="0" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono font-bold bg-white">
                        </div>
                        <div class="md:col-span-1 flex justify-end">
                            <button type="button" @click="removeLine(idx)" x-show="lines.length > 2" title="Hapus Baris"
                                    class="w-8 h-8 shrink-0 rounded-lg text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center">
                                <x-icon name="trash" class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="xl:col-span-1 xl:sticky xl:top-20 bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <h3 class="font-bold text-slate-900 border-b border-slate-100 pb-2">Keseimbangan Jurnal</h3>
            <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Total Debit</span>
                    <span class="font-mono font-bold text-emerald-700" x-text="formatRp(totalDebit)"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Total Kredit</span>
                    <span class="font-mono font-bold text-rose-600" x-text="formatRp(totalCredit)"></span>
                </div>
                <div class="pt-2 border-t border-slate-100 flex justify-between font-bold">
                    <span>Selisih</span>
                    <span class="font-mono" :class="isBalanced ? 'text-emerald-700' : 'text-rose-600'" x-text="formatRp(Math.abs(totalDebit - totalCredit))"></span>
                </div>
            </div>
            <div class="p-3 rounded-xl text-xs font-semibold"
                 :class="isBalanced ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200'"
                 x-text="isBalanced ? 'Jurnal Seimbang — Siap Disimpan' : 'Pastikan Total Debit sama dengan Total Kredit'"></div>
            <button type="submit" :disabled="!isBalanced"
                    class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 disabled:opacity-50 shadow-sm">
                Simpan Jurnal Umum
            </button>
        </div>
    </form>
</div>
@endsection

