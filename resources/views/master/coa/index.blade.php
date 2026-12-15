@extends('layouts.app')

@section('title', 'Daftar Akun (COA)')
@section('page_title', 'Daftar Akun (COA)')

@section('header_actions')
    <button type="button" x-data @click="$dispatch('open-add-coa', { parentId: '' })" title="Tambah Akun COA"
            class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
        <x-icon name="plus" class="w-5 h-5" />
    </button>
@endsection

@section('content')
<div class="space-y-5" x-data="{
    showAdd: false,
    addParentId: '',
    editModal: false,
    editId: null,
    editCode: '',
    editName: '',
    editActive: true,
    editSystem: false
}"
     @open-add-coa.window="addParentId = $event.detail.parentId || ''; showAdd = true"
     @open-edit-coa.window="editId = $event.detail.id; editCode = $event.detail.code; editName = $event.detail.name; editActive = $event.detail.active; editSystem = $event.detail.system; editModal = true">

    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-sm text-emerald-900">
        <span class="font-semibold">Tips untuk Admin:</span> Klik folder kategori di bawah untuk melihat daftar akun di dalamnya.
        Jika ingin menambah rekening baru (misalnya <em>Bank Majalengka</em>), cukup klik <strong>+ Tambah Akun</strong>, pilih grup <strong>Kas &amp; Bank</strong>, lalu isi namanya — kode akun dan aturan debit/kredit diatur otomatis oleh sistem.
    </div>

    {{-- Folder Tree --}}
    <div class="space-y-3">
        @foreach ($roots as $root)
            @include('master.coa._node', ['node' => $root, 'depth' => 0])
        @endforeach
    </div>

    {{-- Modal Tambah Akun --}}
    <div x-show="showAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="showAdd = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Tambah Akun COA Baru</h3>
                <button type="button" @click="showAdd = false" title="Tutup" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0"><x-icon name="x" class="w-4 h-4" /></button>
            </div>

            <form method="POST" action="{{ route('coa.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Grup Induk (Folder)</label>
                    <select name="parent_id" x-model="addParentId" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                        <option value="">-- Pilih Grup Induk --</option>
                        @foreach ($parentGroups as $group)
                            <option value="{{ $group->id }}">{{ $group->code }} — {{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Akun</label>
                    <input type="text" name="name" required placeholder="Contoh: Bank Majalengka"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kode Akun <span class="text-xs text-slate-400">(opsional, otomatis jika kosong)</span></label>
                    <input type="text" name="code" placeholder="Otomatis dari sistem"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="is_header" value="1" class="rounded border-slate-300 text-emerald-600">
                    <span>Jadikan sebagai folder/grup induk (bukan akun transaksi)</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showAdd = false" class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-700">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Akun --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="editModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Edit Akun <span class="font-mono text-emerald-700" x-text="editCode"></span></h3>
                <button type="button" @click="editModal = false" title="Tutup" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0"><x-icon name="x" class="w-4 h-4" /></button>
            </div>

            <form method="POST" :action="'{{ url('/master/coa') }}/' + editId" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Akun</label>
                    <input type="text" name="name" x-model="editName" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600" x-show="!editSystem">
                    <input type="checkbox" name="is_active" value="1" x-model="editActive" class="rounded border-slate-300 text-emerald-600">
                    <span>Akun Aktif</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-700">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

