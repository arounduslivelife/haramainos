@extends('layouts.app')

@section('title', 'Master Supplier')
@section('page_title', 'Master Supplier')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="{ editItem: null }">
    {{-- Form Tambah Supplier --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs h-fit space-y-4">
        <div>
            <h2 class="font-bold text-slate-900">Tambah Supplier Baru</h2>
            <p class="text-xs text-slate-500">Toko koper, konveksi kain ihram/mukena, percetakan buku doa, dll.</p>
        </div>

        <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Supplier / Toko *</label>
                <input type="text" name="name" required placeholder="Contoh: Grosir Koper Tanah Abang"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kontak / PIC</label>
                    <input type="text" name="contact_person" placeholder="H. Ahmad" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WA</label>
                    <input type="text" name="phone" inputmode="tel" placeholder="0812xxxx" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat</label>
                <textarea name="address" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Rekening supplier / keterangan..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                Simpan Supplier
            </button>
        </form>
    </div>

    {{-- Daftar Supplier --}}
    <div class="lg:col-span-2 space-y-4">
        <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-3 flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama supplier, PIC, atau no. HP..."
                   class="flex-1 px-3 py-2 rounded-xl border border-slate-300 text-sm">
            <button type="submit" title="Cari" class="w-10 h-10 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center shrink-0">
                <x-icon name="search" class="w-4 h-4" />
            </button>
        </form>

        <div class="space-y-2.5">
            @forelse ($suppliers as $sup)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900">{{ $sup->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $sup->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $sup->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold">
                                {{ $sup->purchase_invoices_count }} Faktur
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            PIC: {{ $sup->contact_person ?? '-' }} • HP: {{ $sup->phone ?? '-' }}
                        </div>
                        @if ($sup->address)
                            <div class="text-xs text-slate-400 mt-0.5">{{ $sup->address }}</div>
                        @endif
                    </div>
                    <button type="button" title="Edit Supplier"
                            @click="editItem = {{ json_encode($sup->only(['id', 'name', 'contact_person', 'phone', 'address', 'notes', 'is_active'])) }}"
                            class="w-9 h-9 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center self-start sm:self-center shrink-0">
                        <x-icon name="pencil" class="w-4 h-4" />
                    </button>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">Belum ada data supplier.</div>
            @endforelse
        </div>

        <div>{{ $suppliers->links() }}</div>
    </div>

    {{-- Modal Edit Supplier --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="editItem = null" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <h3 class="text-lg font-bold text-slate-900">Edit Supplier</h3>
            <form method="POST" :action="'{{ url('/master/suppliers') }}/' + (editItem ? editItem.id : '')" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Supplier</label>
                    <input type="text" name="name" :value="editItem?.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kontak / PIC</label>
                        <input type="text" name="contact_person" :value="editItem?.contact_person" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP</label>
                        <input type="text" name="phone" :value="editItem?.phone" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat</label>
                    <textarea name="address" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm" x-text="editItem?.address"></textarea>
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

