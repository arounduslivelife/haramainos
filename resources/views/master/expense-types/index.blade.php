@extends('layouts.app')

@section('title', 'Jenis Biaya Paket')
@section('page_title', 'Master Jenis Biaya Paket')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="{ editItem: null }">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs h-fit">
        <h2 class="font-bold text-slate-900 mb-1">Tambah Jenis Biaya</h2>
        <p class="text-xs text-slate-500 mb-4">Contoh: Tiket Pesawat, Hotel, Visa, Muthowif, Catering, dll. Masing-masing terhubung ke COA Beban.</p>

        <form method="POST" action="{{ route('expense-types.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Jenis Biaya</label>
                <input type="text" name="name" required placeholder="Contoh: Biaya Catering & Zamzam"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tautkan ke Akun COA Beban</label>
                <select name="coa_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">-- Pilih Akun COA Beban --</option>
                    @foreach ($expenseCoas as $coa)
                        <option value="{{ $coa->id }}">{{ $coa->code }} — {{ $coa->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                Simpan Jenis Biaya
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-3">
        @foreach ($expenseTypes as $et)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center justify-between gap-3 shadow-xs">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $et->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $et->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $et->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        COA: <span class="font-mono font-semibold text-slate-700">{{ $et->coa?->code }} — {{ $et->coa?->name }}</span>
                    </div>
                </div>
                <button type="button" title="Edit Jenis Biaya"
                        @click="editItem = {{ json_encode(['id' => $et->id, 'name' => $et->name, 'coa_id' => $et->coa_id, 'is_active' => $et->is_active]) }}"
                        class="w-9 h-9 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center shrink-0">
                    <x-icon name="pencil" class="w-4 h-4" />
                </button>
            </div>
        @endforeach
    </div>

    {{-- Modal Edit --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="editItem = null" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <h3 class="text-lg font-bold text-slate-900">Edit Jenis Biaya</h3>
            <form method="POST" :action="'{{ url('/master/expense-types') }}/' + (editItem ? editItem.id : '')" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Jenis Biaya</label>
                    <input type="text" name="name" :value="editItem?.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Akun COA Beban</label>
                    <select name="coa_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white" x-effect="if (editItem) $el.value = editItem.coa_id">
                        @foreach ($expenseCoas as $coa)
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

