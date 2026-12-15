@extends('layouts.app')

@section('title', 'Form Serah Terima Perlengkapan')
@section('page_title', 'Form Serah Terima Parsial')

@section('header_actions')
    <a href="{{ route('handovers.index') }}" title="Kembali ke Riwayat"
       class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
        <x-icon name="arrow-left" class="w-4 h-4" />
    </a>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Pilih Transaksi Jemaah --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-xs">
        <label class="block text-sm font-bold text-slate-900">1. Pilih Jemaah / Transaksi</label>
        @if ($registrations->isEmpty() && ! $selectedRegistration)
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                Semua perlengkapan jemaah yang terdaftar sudah berstatus <strong>Lengkap</strong> (atau belum ada transaksi baru).
            </div>
        @else
            <form method="GET" action="{{ route('handovers.create') }}" class="flex flex-col sm:flex-row gap-2">
                <select name="registration_id" onchange="this.form.submit()"
                        class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    @foreach ($registrations as $r)
                        <option value="{{ $r->id }}" @selected($selectedRegistration?->id === $r->id)>
                            {{ $r->registration_no }} — {{ $r->pilgrim->full_name }} ({{ $r->package->name }}) [{{ strtoupper($r->equipment_status) }}]
                        </option>
                    @endforeach
                    @if ($selectedRegistration && ! $registrations->contains('id', $selectedRegistration->id))
                        <option value="{{ $selectedRegistration->id }}" selected>
                            {{ $selectedRegistration->registration_no }} — {{ $selectedRegistration->pilgrim->full_name }} ({{ $selectedRegistration->package->name }})
                        </option>
                    @endif
                </select>
            </form>
        @endif
    </div>

    @if ($selectedRegistration)
        @php
            $pendingItems = $selectedRegistration->equipments->filter(
                fn ($e) => $e->equipmentItem->isStocked() && $e->ownership === 'company' && ($e->qty_required - $e->qty_handed_over) > 0
            );
        @endphp

        <form method="POST" action="{{ route('handovers.store') }}" enctype="multipart/form-data"
              class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start"
              x-data="{
                previewUrl: '',
                async handlePhoto(event) {
                    const raw = event.target.files[0];
                    if (!raw) return;
                    this.previewUrl = URL.createObjectURL(raw);
                    const compressed = await window.compressImage(raw, 1280, 0.78);
                    const dt = new DataTransfer();
                    dt.items.add(compressed);
                    event.target.files = dt.files;
                }
              }">
            @csrf
            <input type="hidden" name="registration_id" value="{{ $selectedRegistration->id }}">

            {{-- Kolom Kiri: Item & Detail Penyerahan --}}
            <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5 shadow-xs">
                <div>
                    <h2 class="font-bold text-slate-900">2. Pilih Barang yang Diambil Hari Ini</h2>
                    <p class="text-xs text-slate-500">Isi jumlah yang diambil saat kunjungan ini (isi 0 jika barang tersebut belum diambil hari ini).</p>
                </div>

                @if ($pendingItems->isEmpty())
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                        Seluruh perlengkapan jemaah ini sudah diserahkan lengkap.
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($pendingItems as $regEq)
                            @php $sisa = $regEq->qty_required - $regEq->qty_handed_over; @endphp
                            <div class="p-3.5 rounded-xl border border-slate-200 flex items-center justify-between gap-3 bg-slate-50/50">
                                <div>
                                    <div class="font-bold text-slate-900 text-sm">{{ $regEq->equipmentItem->name }}</div>
                                    <div class="text-xs text-slate-500">
                                        Sisa belum diambil: <strong class="text-amber-700">{{ $sisa }} pcs</strong> • Stok gudang: {{ $regEq->equipmentItem->stock_qty }} pcs
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="text-xs text-slate-500">Ambil:</span>
                                    <input type="number" name="items[{{ $regEq->id }}]" min="0" max="{{ $sisa }}" value="{{ $sisa }}"
                                           class="w-20 px-2.5 py-2 rounded-xl border border-slate-300 text-sm font-bold text-center bg-white">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal &amp; Jam Serah Terima *</label>
                            <input type="datetime-local" name="handover_date" value="{{ now()->format('Y-m-d\TH:i') }}" required
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Penerima Barang</label>
                            <input type="text" name="receiver_name" value="{{ old('receiver_name', $selectedRegistration->pilgrim->full_name) }}"
                                   placeholder="Nama jemaah / keluarga yang mengambil"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Tambahan <span class="text-xs text-slate-400">(opsional)</span></label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Diambil oleh anak jemaah"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                @endif
            </div>

            {{-- Kolom Kanan Sticky: Info Jemaah, Foto Bukti & Tombol Simpan --}}
            @if ($pendingItems->isNotEmpty())
                <div class="xl:col-span-1 xl:sticky xl:top-20 space-y-4">
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
                        <div class="border-b border-slate-100 pb-3">
                            <div class="text-[10px] uppercase font-semibold text-slate-400">Jemaah Penerima</div>
                            <div class="font-bold text-slate-900">{{ $selectedRegistration->pilgrim->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $selectedRegistration->package->name }} • {{ $selectedRegistration->registration_no }}</div>
                        </div>

                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-emerald-900 text-sm">Foto Bukti (Wajib)</div>
                                    <div class="text-[11px] text-emerald-800">Kamera HP / unggah foto penyerahan.</div>
                                </div>
                                <label title="Ambil / Pilih Foto Bukti"
                                       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 cursor-pointer shrink-0 shadow-xs">
                                    <x-icon name="camera" class="w-5 h-5" />
                                    <input type="file" name="photo" accept="image/*" capture="environment" required class="hidden" @change="handlePhoto($event)">
                                </label>
                            </div>
                            <template x-if="previewUrl">
                                <img :src="previewUrl" alt="Preview Bukti" class="w-full max-h-60 rounded-xl border border-emerald-300 object-contain bg-white p-1">
                            </template>
                            <div x-show="!previewUrl" class="py-6 text-center text-xs text-emerald-700/70 border border-dashed border-emerald-300 rounded-xl bg-white/60">
                                Belum ada foto dipilih
                            </div>
                        </div>

                        <div class="space-y-2 pt-1">
                            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                                Simpan Tiket Serah Terima
                            </button>
                            <a href="{{ route('handovers.index') }}" class="block w-full text-center py-2.5 px-4 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                Batal
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </form>
    @endif
</div>
@endsection
