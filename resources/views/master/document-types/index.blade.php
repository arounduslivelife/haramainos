@extends('layouts.app')

@section('title', 'Checklist Dokumen Persyaratan')
@section('page_title', 'Master Dokumen Persyaratan')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="{ editItem: null }">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs h-fit">
        <h2 class="font-bold text-slate-900 mb-1">Tambah Jenis Dokumen</h2>
        <p class="text-xs text-slate-500 mb-4">Daftar ini akan otomatis muncul sebagai checklist kelengkapan dokumen di setiap transaksi jemaah.</p>

        <form method="POST" action="{{ route('document-types.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Dokumen</label>
                <input type="text" name="name" required placeholder="Contoh: Surat Izin Suami / Mahram"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="is_required" value="1" checked class="rounded border-slate-300 text-emerald-600">
                <span>Dokumen Wajib</span>
            </label>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                Simpan Dokumen
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-3">
        @foreach ($documentTypes as $doc)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-bold text-slate-900">{{ $doc->name }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $doc->is_required ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $doc->is_required ? 'Wajib' : 'Opsional' }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $doc->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $doc->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <button type="button" title="Edit Dokumen"
                        @click="editItem = {{ json_encode(['id' => $doc->id, 'name' => $doc->name, 'is_required' => $doc->is_required, 'is_active' => $doc->is_active]) }}"
                        class="w-9 h-9 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center shrink-0">
                    <x-icon name="pencil" class="w-4 h-4" />
                </button>
            </div>
        @endforeach
    </div>

    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="editItem = null" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <h3 class="text-lg font-bold text-slate-900">Edit Master Dokumen</h3>
            <form method="POST" :action="'{{ url('/master/document-types') }}/' + (editItem ? editItem.id : '')" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Dokumen</label>
                    <input type="text" name="name" :value="editItem?.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="is_required" value="1" :checked="editItem?.is_required" class="rounded border-slate-300 text-emerald-600">
                    <span>Dokumen Wajib</span>
                </label>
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

