@extends('layouts.app')

@section('title', $package->exists ? 'Edit Paket' : 'Buat Paket Baru')
@section('page_title', $package->exists ? 'Edit Paket: ' . $package->name : 'Buat Paket Baru')

@section('header_actions')
    <a href="{{ route('packages.index') }}" title="Kembali"
       class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
        <x-icon name="arrow-left" class="w-4 h-4" />
    </a>
@endsection

@section('content')
<form method="POST" action="{{ $package->exists ? route('packages.update', $package) : route('packages.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
    @csrf
    @if ($package->exists)
        @method('PUT')
    @endif

    <div class="xl:col-span-2 space-y-6">

    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <h2 class="font-bold text-slate-900">Informasi Paket</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kode Paket</label>
                <input type="text" name="code" value="{{ old('code', $package->code) }}" required placeholder="UMR-2026-SYW"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Program</label>
                <select name="type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="umroh" @selected(old('type', $package->type) === 'umroh')>Umroh</option>
                    <option value="haji" @selected(old('type', $package->type) === 'haji')>Haji</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Paket</label>
                <input type="text" name="name" value="{{ old('name', $package->name) }}" required placeholder="Umroh Syawal 9 Hari Hotel Dekat"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Berangkat</label>
                <input type="date" name="departure_date" value="{{ old('departure_date', $package->departure_date?->format('Y-m-d')) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Pulang <span class="text-xs text-slate-400">(opsional)</span></label>
                <input type="date" name="return_date" value="{{ old('return_date', $package->return_date?->format('Y-m-d')) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Harga Dasar Paket (Rp)</label>
                <input type="text" name="base_price" data-rupiah value="{{ old('base_price', $package->base_price ? (int) $package->base_price : '') }}" required placeholder="28.500.000"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kamar Bawaan</label>
                    <select name="default_room_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        <option value="quad" @selected(old('default_room_type', $package->default_room_type) === 'quad')>Quad (Sekamar 4)</option>
                        <option value="triple" @selected(old('default_room_type', $package->default_room_type) === 'triple')>Triple (Sekamar 3)</option>
                        <option value="double" @selected(old('default_room_type', $package->default_room_type) === 'double')>Double (Sekamar 2)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kuota Seat</label>
                    <input type="number" name="quota" min="1" value="{{ old('quota', $package->quota ?? 45) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
            @if ($package->exists)
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Status Paket</label>
                    <select name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white font-semibold">
                        <option value="open" @selected(old('status', $package->status) === 'open')>Buka Pendaftaran (Aktif — tampil di Dashboard)</option>
                        <option value="departed" @selected(old('status', $package->status) === 'departed')>Sudah Berangkat (Departed)</option>
                        <option value="completed" @selected(old('status', $package->status) === 'completed')>Selesai / Arsip (Completed)</option>
                    </select>
                </div>
            @endif
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan / Fasilitas <span class="text-xs text-slate-400">(opsional)</span></label>
                <textarea name="description" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">{{ old('description', $package->description) }}</textarea>
            </div>
        </div>
    </div>

    {{-- Info Operasional (Hotel, Tour Leader, Muthawif, PIC — untuk ID Card, Stiker Koper & Roomlist) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div>
            <h2 class="font-bold text-slate-900">Info Operasional Keberangkatan <span class="text-xs font-normal text-slate-400">(opsional, bisa diisi menyusul)</span></h2>
            <p class="text-xs text-slate-500">Otomatis dipakai pada cetak <strong>ID Card Tas, Stiker Koper, Roomlist, &amp; Manifest</strong>.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Hotel Makkah</label>
                <input type="text" name="hotel_makkah" value="{{ old('hotel_makkah', $package->hotel_makkah) }}" placeholder="Contoh: Pullman Zamzam / Anjum"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Hotel Madinah</label>
                <input type="text" name="hotel_madinah" value="{{ old('hotel_madinah', $package->hotel_madinah) }}" placeholder="Contoh: Anwar Al Madinah"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Tour Leader (TL)</label>
                <input type="text" name="tour_leader_name" value="{{ old('tour_leader_name', $package->tour_leader_name) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. HP Tour Leader</label>
                <input type="text" name="tour_leader_phone" value="{{ old('tour_leader_phone', $package->tour_leader_phone) }}" placeholder="0812xxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Muthawif</label>
                <input type="text" name="muthawif_name" value="{{ old('muthawif_name', $package->muthawif_name) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. HP Muthawif</label>
                <input type="text" name="muthawif_phone" value="{{ old('muthawif_phone', $package->muthawif_phone) }}" placeholder="+966xxxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">No. HP PIC / Kantor Darurat</label>
                <input type="text" name="pic_phone" value="{{ old('pic_phone', $package->pic_phone) }}" placeholder="0812xxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
    </div>

    {{-- Perlengkapan Bawaan Paket (dengan Peruntukan Gender) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div>
            <h2 class="font-bold text-slate-900">Perlengkapan Bawaan Paket (Berstok)</h2>
            <p class="text-xs text-slate-500">Centang perlengkapan yang termasuk di paket ini dan tentukan peruntukannya (Semua / Khusus Laki-laki / Khusus Perempuan). Form pendaftaran jemaah otomatis menyesuaikan jenis kelamin.</p>
        </div>

        <div class="space-y-2.5">
            @foreach ($stockedItems as $item)
                @php
                    $checked = $package->exists
                        ? array_key_exists($item->id, $selectedEquipments)
                        : true;
                    $qty = $selectedEquipments[$item->id] ?? 1;
                    $tGender = $selectedGenders[$item->id] ?? ($item->target_gender ?? 'all');
                @endphp
                <div x-data="{ included: {{ $checked ? 'true' : 'false' }} }"
                     :class="included ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/50 opacity-65'"
                     class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 p-3 rounded-xl border transition">
                    <label class="flex items-center gap-2.5 text-sm font-medium text-slate-800 cursor-pointer">
                        <input type="checkbox" name="equipments[]" value="{{ $item->id }}" x-model="included"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>{{ $item->name }}</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <select name="equipment_gender[{{ $item->id }}]" @change="included = true"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium bg-white">
                            <option value="all" @selected($tGender === 'all')>Semua Gender</option>
                            <option value="L" @selected($tGender === 'L')>Khusus Laki-laki</option>
                            <option value="P" @selected($tGender === 'P')>Khusus Perempuan</option>
                        </select>
                        <div class="flex items-center gap-1">
                            <span class="text-xs text-slate-400">Qty / Jemaah</span>
                            <input type="number" name="equipment_qty[{{ $item->id }}]" min="1" value="{{ $qty }}" @input="included = true"
                                   class="w-14 px-2 py-1.5 rounded-lg border border-slate-300 text-xs text-center bg-white">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    </div>

    {{-- Kolom Kanan Sticky: Banner Portrait & Tombol Simpan --}}
    <div class="xl:col-span-1 xl:sticky xl:top-20 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs"
             x-data="{
                bannerPreview: @js($package->banner_path ? asset('storage/' . $package->banner_path) : ''),
                async handleBanner(event) {
                    const raw = event.target.files[0];
                    if (!raw) return;
                    try {
                        const jpg = await window.compressImage(raw, 1000, 0.88);
                        const dt = new DataTransfer();
                        dt.items.add(jpg);
                        event.target.files = dt.files;
                        this.bannerPreview = URL.createObjectURL(jpg);
                    } catch (e) {
                        this.bannerPreview = URL.createObjectURL(raw);
                    }
                }
             }">
            <div>
                <h3 class="font-bold text-slate-900 text-sm">Banner / Brosur Paket (Portrait)</h3>
                <p class="text-[11px] text-slate-500">Tampil di Dashboard Paket Aktif. Jika kosong, otomatis tampil poster inisial paket.</p>
            </div>

            <div class="aspect-[3/4] w-full max-w-[220px] mx-auto rounded-2xl overflow-hidden border border-slate-200 bg-slate-50 flex items-center justify-center">
                <template x-if="bannerPreview">
                    <img :src="bannerPreview" alt="Banner Paket" class="w-full h-full object-cover">
                </template>
                <div x-show="!bannerPreview" class="text-center p-4 space-y-1.5">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-600 text-white font-bold text-xl flex items-center justify-center">
                        {{ strtoupper(substr($package->code ?: ($package->name ?: 'PK'), 0, 2)) }}
                    </div>
                    <div class="text-[11px] text-slate-400">Preview Brosur 3:4</div>
                </div>
            </div>

            <input type="file" name="banner" accept="image/*" @change="handleBanner($event)"
                   class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700">

            <ul class="text-xs text-slate-600 space-y-1.5 list-disc list-inside pt-2 border-t border-slate-100">
                <li><strong>Harga Dasar</strong> sudah termasuk visa, paspor, kamar bawaan, dan perlengkapan yang dicentang.</li>
                <li>Atur <strong>Peruntukan Gender</strong> pada perlengkapan agar transaksi otomatis memisahkan L/P.</li>
            </ul>
            <div class="space-y-2 pt-2 border-t border-slate-100">
                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                    {{ $package->exists ? 'Simpan Perubahan Paket' : 'Simpan Paket Baru' }}
                </button>
                <a href="{{ route('packages.index') }}" class="block w-full text-center py-2.5 px-4 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>
@endsection
