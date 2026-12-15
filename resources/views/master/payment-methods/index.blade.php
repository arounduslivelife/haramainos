@extends('layouts.app')

@section('title', 'Jenis Pembayaran (Kas & Bank)')
@section('page_title', 'Jenis Pembayaran (Kas & Bank)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="{ editItem: null }">
    {{-- Form Tambah --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs h-fit">
        <h2 class="font-bold text-slate-900 mb-1">Tambah Jenis Pembayaran</h2>
        <p class="text-xs text-slate-500 mb-4">Hubungkan rekening/kas dengan akun COA agar jurnal berjalan otomatis. Belum ada akun banknya? <a href="{{ route('coa.index') }}" class="text-emerald-600 font-semibold hover:underline">Tambah di COA</a>.</p>

        <form method="POST" action="{{ route('payment-methods.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Metode / Bank</label>
                <input type="text" name="name" required placeholder="Contoh: Transfer Bank Majalengka"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Rekening <span class="text-xs text-slate-400">(opsional)</span></label>
                <input type="text" name="account_number" placeholder="1234-5678-90"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Atas Nama <span class="text-xs text-slate-400">(opsional)</span></label>
                <input type="text" name="account_holder" placeholder="PT Travel Umroh"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tautkan ke Akun COA</label>
                <select name="coa_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">-- Pilih Akun Kas / Bank --</option>
                    @foreach ($cashBankCoas as $coa)
                        <option value="{{ $coa->id }}">{{ $coa->code }} — {{ $coa->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                Simpan Jenis Pembayaran
            </button>
        </form>
    </div>

    {{-- Daftar --}}
    <div class="lg:col-span-2 space-y-3">
        @foreach ($paymentMethods as $pm)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $pm->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $pm->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $pm->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        COA: <span class="font-mono font-semibold text-slate-700">{{ $pm->coa?->code }} — {{ $pm->coa?->name }}</span>
                        @if ($pm->account_number)
                            • No. Rek: {{ $pm->account_number }} ({{ $pm->account_holder }})
                        @endif
                    </div>
                </div>
                <button type="button" title="Edit Jenis Pembayaran"
                        @click="editItem = {{ json_encode(['id' => $pm->id, 'name' => $pm->name, 'account_number' => $pm->account_number, 'account_holder' => $pm->account_holder, 'coa_id' => $pm->coa_id, 'is_active' => $pm->is_active]) }}"
                        class="w-9 h-9 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center self-start sm:self-center shrink-0">
                    <x-icon name="pencil" class="w-4 h-4" />
                </button>
            </div>
        @endforeach
    </div>

    {{-- Modal Edit --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="editItem = null" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4" x-if="editItem">
            <h3 class="text-lg font-bold text-slate-900">Edit Jenis Pembayaran</h3>
            <form method="POST" :action="'{{ url('/master/payment-methods') }}/' + (editItem ? editItem.id : '')" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Metode / Bank</label>
                    <input type="text" name="name" :value="editItem?.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Rekening</label>
                    <input type="text" name="account_number" :value="editItem?.account_number" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Atas Nama</label>
                    <input type="text" name="account_holder" :value="editItem?.account_holder" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tautkan ke Akun COA</label>
                    <select name="coa_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white" x-effect="if (editItem) $el.value = editItem.coa_id">
                        @foreach ($cashBankCoas as $coa)
                            <option value="{{ $coa->id }}">{{ $coa->code }} — {{ $coa->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="is_active" value="1" :checked="editItem?.is_active" class="rounded border-slate-300 text-emerald-600">
                    <span>Aktif</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editItem = null" class="px-4 py-2 rounded-xl border border-slate-300 text-sm">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

