@extends('layouts.app')

@section('title', 'Perlengkapan & Upgradable')
@section('page_title', 'Perlengkapan & Layanan Upgradable')

@section('header_actions')
    <button type="button" x-data @click="$dispatch('open-add-eq')" title="Tambah Item Baru"
            class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
        <x-icon name="plus" class="w-5 h-5" />
    </button>
@endsection

@section('content')
@php
    $genderLabel = ['all' => 'Semua', 'L' => 'Laki-laki', 'P' => 'Perempuan'];
@endphp
<div class="space-y-5" x-data="{
    addModal: false,
    addType: 'stocked',
    editItem: null
}" @open-add-eq.window="addModal = true">

    {{-- Filter Tabs --}}
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        <a href="{{ route('equipment.index', ['tab' => 'all']) }}"
           class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ $tab === 'all' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Semua Item
        </a>
        <a href="{{ route('equipment.index', ['tab' => 'stocked']) }}"
           class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ $tab === 'stocked' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Berstok (Gudang)
        </a>
        <a href="{{ route('equipment.index', ['tab' => 'document']) }}"
           class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ $tab === 'document' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Dokumen (Include Paket)
        </a>
        <a href="{{ route('equipment.index', ['tab' => 'non_stocked']) }}"
           class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ $tab === 'non_stocked' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Upgradable (Kamar / Layanan)
        </a>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Nama Item</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Peruntukan</th>
                    <th class="px-4 py-3 text-right">Stok</th>
                    <th class="px-4 py-3 text-right">HPP Rata-rata</th>
                    <th class="px-4 py-3 text-right">Harga Upgrade</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $item->code }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">
                            {{ $item->name }}
                            @if (! $item->is_active)
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px]">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($item->isStocked())
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">Berstok</span>
                            @elseif ($item->isDocument())
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700">Dokumen</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">Upgradable</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs font-medium text-slate-600">
                            {{ $genderLabel[$item->target_gender ?? 'all'] ?? 'Semua' }}
                        </td>
                        <td class="px-4 py-3 text-right font-semibold {{ $item->isStocked() && $item->stock_qty <= 5 ? 'text-rose-600' : 'text-slate-800' }}">
                            {{ $item->isStocked() ? number_format($item->stock_qty, 0, ',', '.') : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-slate-700">
                            {{ $item->isStocked() ? \App\Support\Format::rupiah($item->avg_hpp) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-slate-700">
                            {{ $item->selling_price > 0 ? \App\Support\Format::rupiah($item->selling_price) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                @if ($item->isStocked())
                                    <a href="{{ route('equipment.show', $item) }}" title="Kartu Stok"
                                       class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 transition shrink-0">
                                        <x-icon name="boxes" class="w-4 h-4" />
                                    </a>
                                @endif
                                <button type="button" title="Edit Item"
                                        @click="editItem = {{ json_encode(['id' => $item->id, 'name' => $item->name, 'item_type' => $item->item_type, 'target_gender' => $item->target_gender ?? 'all', 'selling_price' => (int) $item->selling_price, 'is_active' => $item->is_active]) }}"
                                        class="w-8 h-8 rounded-lg border border-slate-200 text-slate-600 inline-flex items-center justify-center hover:bg-slate-50 transition shrink-0">
                                    <x-icon name="pencil" class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-slate-500">Belum ada data equipment.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @foreach ($items as $item)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="font-mono text-xs text-slate-400">{{ $item->code }} • {{ $genderLabel[$item->target_gender ?? 'all'] ?? 'Semua' }}</span>
                        <div class="font-bold text-slate-900">{{ $item->name }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $item->isStocked() ? 'bg-emerald-50 text-emerald-700' : ($item->isDocument() ? 'bg-amber-50 text-amber-700' : 'bg-indigo-50 text-indigo-700') }}">
                        {{ $item->isStocked() ? 'Berstok' : ($item->isDocument() ? 'Dokumen' : 'Upgradable') }}
                    </span>
                </div>

                @if ($item->isStocked())
                    <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 p-3 rounded-xl">
                        <div>
                            <div class="text-slate-400">Stok Gudang</div>
                            <div class="font-bold text-base {{ $item->stock_qty <= 5 ? 'text-rose-600' : 'text-slate-900' }}">{{ number_format($item->stock_qty, 0, ',', '.') }} pcs</div>
                        </div>
                        <div>
                            <div class="text-slate-400">HPP Rata-rata</div>
                            <div class="font-bold text-sm text-slate-800">{{ \App\Support\Format::rupiah($item->avg_hpp) }}</div>
                        </div>
                    </div>
                @elseif ($item->isDocument())
                    <div class="text-xs bg-amber-50/60 p-3 rounded-xl text-amber-800">
                        Dokumen Persyaratan (Include Paket — Diurus Perusahaan / Sudah Punya)
                    </div>
                @else
                    <div class="text-xs bg-indigo-50/60 p-3 rounded-xl flex justify-between">
                        <span class="text-slate-600">Harga Upgrade</span>
                        <span class="font-bold text-indigo-800">{{ \App\Support\Format::rupiah($item->selling_price) }}</span>
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2">
                    @if ($item->isStocked())
                        <a href="{{ route('equipment.show', $item) }}" title="Kartu Stok"
                           class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 inline-flex items-center justify-center shrink-0">
                            <x-icon name="boxes" class="w-4 h-4" />
                        </a>
                    @endif
                    <button type="button" title="Edit Item"
                            @click="editItem = {{ json_encode(['id' => $item->id, 'name' => $item->name, 'item_type' => $item->item_type, 'target_gender' => $item->target_gender ?? 'all', 'selling_price' => (int) $item->selling_price, 'is_active' => $item->is_active]) }}"
                            class="w-9 h-9 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center shrink-0">
                        <x-icon name="pencil" class="w-4 h-4" />
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Modal Tambah Item --}}
    <div x-show="addModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="addModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Tambah Equipment / Upgradable</h3>
                <button type="button" @click="addModal = false" title="Tutup" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <form method="POST" action="{{ route('equipment.store') }}" class="space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kode</label>
                        <input type="text" name="code" required placeholder="EQ-007" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jenis</label>
                        <select name="item_type" x-model="addType" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                            <option value="stocked">Berstok (Fisik)</option>
                            <option value="document">Dokumen (Include Paket)</option>
                            <option value="non_stocked">Upgradable (Berbayar)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Item</label>
                    <input type="text" name="name" required placeholder="Contoh: Sabuk Ihram / Upgrade Kereta Cepat" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div x-show="addType === 'stocked'">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Peruntukan Default</label>
                    <select name="target_gender" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        <option value="all">Semua (Laki-laki &amp; Perempuan)</option>
                        <option value="L">Khusus Laki-laki</option>
                        <option value="P">Khusus Perempuan</option>
                    </select>
                </div>
                <div x-show="addType === 'non_stocked'">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Harga Tambahan / Upgrade (Rp)</label>
                    <input type="text" name="selling_price" data-rupiah placeholder="2.500.000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-sm">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Item --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="editItem = null" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Edit Equipment</h3>
                <button type="button" @click="editItem = null" title="Tutup" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <form method="POST" :action="'{{ url('/master/equipment') }}/' + (editItem ? editItem.id : '')" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Item</label>
                    <input type="text" name="name" :value="editItem?.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div x-show="editItem?.item_type === 'stocked'">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Peruntukan Default</label>
                    <select name="target_gender" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white" x-effect="if (editItem) $el.value = editItem.target_gender">
                        <option value="all">Semua (Laki-laki &amp; Perempuan)</option>
                        <option value="L">Khusus Laki-laki</option>
                        <option value="P">Khusus Perempuan</option>
                    </select>
                </div>
                <div x-show="editItem?.item_type === 'non_stocked'">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Harga Tambahan / Upgrade (Rp)</label>
                    <input type="text" name="selling_price" data-rupiah :value="editItem ? window.formatRupiahInput(editItem.selling_price) : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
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
