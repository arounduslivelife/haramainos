@extends('layouts.app')

@section('title', 'Detail Transaksi — ' . $registration->registration_no)
@section('page_title', $registration->registration_no)

@section('header_actions')
    <div class="flex items-center gap-1.5">
        @if ($registration->remaining_balance > 0)
            <a href="{{ route('payments.create', ['registration_id' => $registration->id]) }}" title="Terima Pembayaran"
               class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                <x-icon name="wallet" class="w-4 h-4" />
            </a>
        @endif
        @if ($registration->equipment_status !== 'completed')
            <a href="{{ route('handovers.create', ['registration_id' => $registration->id]) }}" title="Buat Serah Terima Perlengkapan"
               class="w-10 h-10 rounded-xl bg-sky-600 text-white inline-flex items-center justify-center hover:bg-sky-700 shrink-0">
                <x-icon name="package-check" class="w-4 h-4" />
            </a>
        @endif
        @if ($registration->status !== 'departed' && $availablePackages->isNotEmpty())
            <button type="button" x-data @click="$dispatch('open-switch-pkg')" title="Ganti Paket (Reschedule)"
                    class="w-10 h-10 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 inline-flex items-center justify-center hover:bg-amber-100 shrink-0">
                <x-icon name="refresh" class="w-4 h-4" />
            </button>
        @endif
        <button type="button" x-data @click="$dispatch('open-health-modal')" title="Isi / Edit Surat Pernyataan Kesehatan"
                class="w-10 h-10 shrink-0 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 inline-flex items-center justify-center hover:bg-rose-100 cursor-pointer">
            <x-icon name="clipboard-list" class="w-4 h-4" />
        </button>
        <a href="{{ route('print.registration', $registration) }}" target="_blank" title="Cetak Formulir Pendaftaran & Pernyataan Kesehatan"
           class="w-10 h-10 shrink-0 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900">
            <x-icon name="printer" class="w-4 h-4" />
        </a>
        <a href="{{ route('registrations.index') }}" title="Kembali ke Daftar Transaksi"
           class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
            <x-icon name="arrow-left" class="w-4 h-4" />
        </a>
    </div>
@endsection

@section('content')
@php
    $payPct = $registration->total_price > 0
        ? min(100, round(($registration->total_paid / $registration->total_price) * 100))
        : 100;
    $docEquipments = $registration->equipments->filter(fn ($e) => $e->equipmentItem?->isDocument());
    $nonDocEquipments = $registration->equipments->filter(fn ($e) => ! $e->equipmentItem?->isDocument());
    $docsSubmitted = $docEquipments->where('is_submitted', true)->count();
    $docsTotal = $docEquipments->count();
    $passportStatus = $registration->passportValidityStatus();
    $nameWarnings = $registration->nameDiscrepancies();
    $healthQuestions = \App\Models\Registration::healthQuestions();
    $healthAnswers = $registration->resolvedHealthDeclaration();
@endphp

<div class="space-y-6" x-data="{ switchModal: false, passportModal: false, healthModal: false, roomModal: false, passportMode: '{{ $registration->pilgrim->passports->isNotEmpty() ? 'existing' : 'new' }}' }"
     @open-switch-pkg.window="switchModal = true"
     @open-passport-modal.window="passportModal = true"
     @open-health-modal.window="healthModal = true">

    {{-- Peringatan Otomatis: Masa Berlaku Paspor < 6 Bulan & Beda Ejaan Nama --}}
    @if (in_array($passportStatus, ['expired', 'expiring_soon'], true) || ! empty($nameWarnings))
        <div class="space-y-2">
            @if ($passportStatus === 'expired')
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-xs flex items-start gap-2.5">
                    <x-icon name="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5" />
                    <span><strong>Paspor Kedaluwarsa!</strong> Masa berlaku paspor ({{ $registration->passport?->expiry_date?->format('d M Y') }}) sudah lewat sebelum tanggal berangkat ({{ $registration->package->departure_date->format('d M Y') }}). Segera ajukan perpanjangan paspor.</span>
                </div>
            @elseif ($passportStatus === 'expiring_soon')
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex items-start gap-2.5">
                    <x-icon name="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5" />
                    <span><strong>Peringatan Paspor &lt; 6 Bulan:</strong> Masa berlaku paspor ({{ $registration->passport?->expiry_date?->format('d M Y') }}) kurang dari 6 bulan dari tanggal keberangkatan ({{ $registration->package->departure_date->format('d M Y') }}). Wajib perpanjangan sebelum pengajuan visa.</span>
                </div>
            @endif

            @if (! empty($nameWarnings))
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs space-y-1">
                    <div class="font-bold flex items-center gap-2">
                        <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                        <span>Peringatan Perbedaan Ejaan Nama Antar Dokumen (Tetap Bisa Dilanjutkan):</span>
                    </div>
                    <ul class="list-disc list-inside pl-5 space-y-0.5">
                        @foreach ($nameWarnings as $w)
                            <li><strong>{{ $w['source'] }}:</strong> tertulis <span class="font-mono font-bold">{{ $w['printed_name'] }}</span>, sedangkan di KTP <span class="font-mono font-bold">{{ $w['ktp_name'] }}</span>.</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
    {{-- Header Summary --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-1.5 shadow-xs">
            <div class="text-xs font-semibold uppercase text-slate-400">Jemaah &amp; Paspor</div>
            <a href="{{ route('pilgrims.show', $registration->pilgrim) }}" class="font-bold text-lg text-slate-900 hover:text-emerald-700 block">
                {{ $registration->pilgrim->full_name }}
            </a>
            <div class="text-xs text-slate-500 font-mono">NIK: {{ $registration->pilgrim->nik }}</div>
            <div class="text-xs text-slate-500 flex items-center justify-between gap-2 pt-1">
                <div>
                    @if ($registration->passport)
                        Paspor: <strong class="font-mono text-slate-800">{{ $registration->passport->passport_number }}</strong>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold inline-flex items-center gap-1">
                            <x-icon name="alert-triangle" class="w-3 h-3" /> Belum Ada Paspor
                        </span>
                    @endif
                </div>
                <button type="button" @click="passportModal = true" title="{{ $registration->passport ? 'Ganti Paspor' : 'Input Paspor' }}"
                        class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                    <x-icon name="id-card" class="w-4 h-4" />
                </button>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-1.5 shadow-xs">
            <div class="text-xs font-semibold uppercase text-slate-400">Paket &amp; Kamar</div>
            <div class="font-bold text-slate-900">{{ $registration->package->name }}</div>
            <div class="text-xs text-slate-500">Berangkat: {{ $registration->package->departure_date->format('d M Y') }}</div>
            <div class="text-xs text-slate-500 flex items-center justify-between gap-2">
                <div>Kamar: <strong class="uppercase text-slate-800">{{ $registration->room_type }}</strong> • Status: <strong class="uppercase {{ $registration->status === 'departed' ? 'text-indigo-700' : 'text-emerald-700' }}">{{ $registration->status === 'departed' ? 'Sudah Berangkat' : 'Aktif' }}</strong></div>
                <button type="button" @click="roomModal = true"
                        class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-[11px] font-semibold shrink-0 cursor-pointer">
                    Ubah Kamar
                </button>
            </div>
            @if ($registration->mahrom_name || $registration->needs_wheelchair || $registration->referral_source)
                <div class="text-[11px] text-slate-500 pt-1 border-t border-slate-100 space-y-0.5">
                    @if ($registration->mahrom_name)
                        <div>Mahrom: <strong class="text-slate-700">{{ $registration->mahrom_name }}</strong> {{ $registration->mahrom_relation ? "({$registration->mahrom_relation})" : '' }}</div>
                    @endif
                    @if ($registration->needs_wheelchair)
                        <div class="text-amber-700 font-semibold">Butuh Kursi Roda</div>
                    @endif
                    @if ($registration->referral_source)
                        <div>Referensi: {{ $registration->referral_source }} {{ $registration->referral_name ? "— {$registration->referral_name}" : '' }}</div>
                    @endif
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2 shadow-xs">
            <div class="flex justify-between text-xs">
                <span class="font-semibold uppercase text-slate-400">Progress Pembayaran</span>
                <span class="font-bold text-emerald-700">{{ $payPct }}%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $payPct }}%"></div>
            </div>
            <div class="flex justify-between text-xs pt-1">
                <span class="text-slate-500">Total: <strong>{{ \App\Support\Format::rupiah($registration->total_price) }}</strong></span>
                <span class="font-bold {{ $registration->remaining_balance > 0 ? 'text-amber-600' : 'text-emerald-700' }}">
                    Sisa: {{ \App\Support\Format::rupiah($registration->remaining_balance) }}
                </span>
            </div>
            <div class="text-[11px] text-slate-400">
                Dasar {{ \App\Support\Format::rupiah($registration->base_price) }}
                @if ($registration->addon_total > 0) + Upgrade {{ \App\Support\Format::rupiah($registration->addon_total) }} @endif
                @if ($registration->discount_amount > 0) - Diskon {{ \App\Support\Format::rupiah($registration->discount_amount) }} @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Checklist Kelengkapan Dokumen --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-slate-900 flex items-center gap-2"><x-icon name="file-check" class="w-4 h-4 text-emerald-600" /> Checklist Kelengkapan Dokumen</h2>
                    <p class="text-xs text-slate-500">Terkumpul: <strong>{{ $docsSubmitted }} / {{ $docsTotal }}</strong> dokumen</p>
                </div>
            </div>

            <div class="space-y-2.5">
                @forelse ($docEquipments as $docEq)
                    @php
                        $existingFileUrl = $docEq->file_path ? asset('storage/' . $docEq->file_path) : '';
                        $existingIsPdf = $docEq->file_path ? str_ends_with(strtolower($docEq->file_path), '.pdf') : false;
                    @endphp
                    <form method="POST" action="{{ route('registrations.equipment-documents.update', [$registration, $docEq]) }}" enctype="multipart/form-data"
                          x-data="{
                            own: @js($docEq->ownership),
                            checked: {{ $docEq->is_submitted ? 'true' : 'false' }},
                            hasExistingFile: {{ $docEq->file_path ? 'true' : 'false' }},
                            hasNewFile: false,
                            fileName: '',
                            previewUrl: '',
                            isPdf: false,
                            get hasAnyFile() { return this.hasExistingFile || this.hasNewFile; },
                            get done() { return this.checked || this.hasNewFile; },
                            async handleDocFile(event) {
                                const raw = event.target.files[0];
                                if (!raw) return;
                                let finalFile = raw;
                                this.isPdf = raw.type === 'application/pdf' || raw.name.toLowerCase().endsWith('.pdf');
                                if (!this.isPdf && raw.type.startsWith('image/') && typeof window.compressImage === 'function') {
                                    try {
                                        finalFile = await window.compressImage(raw, 1400, 0.82);
                                    } catch (e) {}
                                }
                                const dt = new DataTransfer();
                                dt.items.add(finalFile);
                                if (this.$refs.docInput) this.$refs.docInput.files = dt.files;
                                event.target.value = '';
                                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                                this.previewUrl = this.isPdf ? '' : URL.createObjectURL(finalFile);
                                this.fileName = finalFile.name;
                                this.hasNewFile = true;
                                this.checked = true;
                            },
                            clearNewFile() {
                                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                                this.previewUrl = '';
                                this.fileName = '';
                                this.isPdf = false;
                                this.hasNewFile = false;
                                if (this.$refs.docInput) this.$refs.docInput.value = '';
                            }
                          }"
                          class="p-3.5 rounded-xl border transition space-y-2.5"
                          :class="done ? 'border-emerald-200 bg-emerald-50/40' : (own === 'company' ? 'border-sky-200 bg-sky-50/30' : 'border-amber-200 bg-amber-50/20')">
                        @csrf
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <label class="flex items-center gap-2 text-sm font-semibold text-slate-800 cursor-pointer">
                                <input type="checkbox" name="is_submitted" value="1" x-model="checked"
                                       class="w-4 h-4 rounded border-slate-300 text-emerald-600">
                                <span>{{ $docEq->equipmentItem->name }}</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <select name="ownership" x-model="own" class="px-2 py-1 rounded-lg border border-slate-200 text-[11px] font-semibold bg-white">
                                    <option value="self">Sudah Punya</option>
                                    <option value="company">Diurus Perusahaan</option>
                                </select>
                                @if ($docEq->file_path)
                                    <a href="{{ $existingFileUrl }}" target="_blank" title="Lihat Berkas Tersimpan"
                                       class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                                        <x-icon name="eye" class="w-3.5 h-3.5" />
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <input type="file" name="file" x-ref="docInput" class="hidden">
                            <label title="Foto Langsung Dokumen (Kamera)"
                                   class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 cursor-pointer shrink-0 shadow-xs">
                                <x-icon name="camera" class="w-4 h-4" />
                                <input type="file" accept="image/*" capture="environment" class="hidden" @change="handleDocFile($event)">
                            </label>
                            <label title="Pilih Foto / PDF dari Galeri atau File"
                                   class="w-9 h-9 rounded-xl bg-white border border-emerald-300 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-50 cursor-pointer shrink-0 shadow-xs">
                                <x-icon name="image" class="w-4 h-4" />
                                <input type="file" accept="image/*,.pdf" class="hidden" @change="handleDocFile($event)">
                            </label>
                            <input type="text" name="printed_name" value="{{ $docEq->printed_name }}" placeholder="Nama di dokumen (cek ejaan)" class="flex-1 min-w-[140px] px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                            <input type="text" name="notes" value="{{ $docEq->notes }}" placeholder="Catatan..." class="w-28 sm:w-32 px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                            <button type="submit" title="Simpan Dokumen" class="w-9 h-9 rounded-xl bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                                <x-icon name="check" class="w-4 h-4" />
                            </button>
                        </div>

                        {{-- Preview File Baru yang Akan Diunggah --}}
                        <div x-show="hasNewFile" x-cloak class="flex items-center gap-2.5 p-2 rounded-xl bg-white border border-emerald-300">
                            <template x-if="!isPdf && previewUrl">
                                <img :src="previewUrl" alt="Preview Dokumen Baru" class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0">
                            </template>
                            <template x-if="isPdf">
                                <div class="w-12 h-12 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 flex items-center justify-center text-[10px] font-bold shrink-0">PDF</div>
                            </template>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-semibold text-slate-800 truncate" x-text="fileName"></div>
                                <div class="text-[11px] text-emerald-700">Klik tombol centang (✓) untuk menyimpan foto ini</div>
                            </div>
                            <button type="button" @click="clearNewFile()" title="Batal pilih file"
                                    class="w-7 h-7 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 inline-flex items-center justify-center shrink-0">
                                <x-icon name="x" class="w-4 h-4" />
                            </button>
                        </div>

                        {{-- Preview Arsip Tersimpan (jika sudah ada di server & belum diganti file baru) --}}
                        @if ($docEq->file_path)
                            <div x-show="!hasNewFile" class="flex items-center gap-2.5 p-2 rounded-xl bg-white/80 border border-slate-200">
                                @if ($existingIsPdf)
                                    <a href="{{ $existingFileUrl }}" target="_blank" class="w-11 h-11 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 flex items-center justify-center text-[10px] font-bold shrink-0">PDF</a>
                                @else
                                    <a href="{{ $existingFileUrl }}" target="_blank" class="shrink-0">
                                        <img src="{{ $existingFileUrl }}" alt="Arsip {{ $docEq->equipmentItem->name }}" class="w-11 h-11 rounded-lg object-cover border border-slate-200">
                                    </a>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-semibold text-slate-800">Arsip dokumen tersimpan</div>
                                    <a href="{{ $existingFileUrl }}" target="_blank" class="text-[11px] text-emerald-700 hover:underline">Buka / Lihat ukuran penuh</a>
                                </div>
                            </div>
                        @endif

                        {{-- Peringatan Soft-Required jika dicentang selesai tapi foto belum diunggah --}}
                        <div x-show="checked && !hasAnyFile" x-cloak class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-[11px] text-amber-800 flex items-start gap-1.5">
                            <x-icon name="info" class="w-3.5 h-3.5 shrink-0 mt-0.5" />
                            <span>Foto/scan berkas belum dilampirkan — disarankan unggah foto via tombol Kamera/Galeri di atas.</span>
                        </div>
                        @if ($docEq->hasNameMismatch($registration->pilgrim->full_name))
                            <div class="p-2 rounded-lg bg-amber-100/80 border border-amber-300 text-[11px] text-amber-900 flex items-center gap-1.5">
                                <x-icon name="alert-triangle" class="w-3.5 h-3.5 shrink-0" />
                                <span><strong>Beda Ejaan:</strong> Nama di dokumen ini (<strong>{{ $docEq->printed_name }}</strong>) ≠ KTP (<strong>{{ $registration->pilgrim->full_name }}</strong>).</span>
                            </div>
                        @endif

                        {{-- Instruksi Dinamis untuk Admin --}}
                        <div class="pt-1 border-t border-slate-200/60 flex items-center gap-1.5 text-[11px] font-semibold">
                            <template x-if="!done && own === 'self'">
                                <span class="inline-flex items-center gap-1.5 text-amber-700">
                                    <x-icon name="alert-triangle" class="w-3.5 h-3.5 shrink-0" />
                                    <span>Instruksi: Minta dokumen ini ke jemaah.</span>
                                </span>
                            </template>
                            <template x-if="!done && own === 'company'">
                                <span class="inline-flex items-center gap-1.5 text-sky-700">
                                    <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                                    <span>Instruksi: Segera proses / buatkan dokumen ini untuk jemaah.</span>
                                </span>
                            </template>
                            <template x-if="done && own === 'self'">
                                <span class="inline-flex items-center gap-1.5 text-emerald-700">
                                    <x-icon name="check" class="w-3.5 h-3.5 shrink-0" />
                                    <span>Selesai: Dokumen sudah diterima dari jemaah.</span>
                                </span>
                            </template>
                            <template x-if="done && own === 'company'">
                                <span class="inline-flex items-center gap-1.5 text-emerald-700">
                                    <x-icon name="check" class="w-3.5 h-3.5 shrink-0" />
                                    <span>Selesai: Dokumen telah selesai diurus perusahaan.</span>
                                </span>
                            </template>
                        </div>
                    </form>
                @empty
                    <div class="text-xs text-slate-400 py-4 text-center">Belum ada item dokumen pada transaksi ini.</div>
                @endforelse
            </div>
        </div>

        {{-- Daftar Perlengkapan & Riwayat Ganti Paket --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-xs">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-slate-900 flex items-center gap-2"><x-icon name="luggage" class="w-4 h-4 text-emerald-600" /> Perlengkapan &amp; Upgrade</h2>
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $registration->equipment_status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                        {{ ucfirst($registration->equipment_status) }}
                    </span>
                </div>

                <div class="divide-y divide-slate-100 text-sm">
                    @foreach ($nonDocEquipments as $eq)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-slate-800">{{ $eq->equipmentItem->name }}</div>
                                <div class="text-xs text-slate-500">
                                    @if (! $eq->equipmentItem->isStocked())
                                        Add-on Non-Stok (+{{ \App\Support\Format::rupiah($eq->extra_price) }})
                                    @elseif ($eq->ownership === 'self')
                                        Milik Sendiri (Tanpa HPP)
                                    @else
                                        Stok Perusahaan • Diambil: <strong>{{ $eq->qty_handed_over }} / {{ $eq->qty_required }}</strong>
                                    @endif
                                </div>
                            </div>
                            @if ($eq->equipmentItem->isStocked() && $eq->ownership === 'company')
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $eq->qty_handed_over >= $eq->qty_required ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $eq->qty_handed_over >= $eq->qty_required ? 'Sudah Diambil' : 'Sisa ' . ($eq->qty_required - $eq->qty_handed_over) }}
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Riwayat Pembayaran --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-xs">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-slate-900 flex items-center gap-2"><x-icon name="wallet" class="w-4 h-4 text-emerald-600" /> Riwayat Pembayaran</h2>
                    @if ($registration->remaining_balance > 0)
                        <a href="{{ route('payments.create', ['registration_id' => $registration->id]) }}" title="Terima Pembayaran"
                           class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                            <x-icon name="plus" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
                <div class="space-y-2 text-sm">
                    @forelse ($registration->payments as $pay)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-mono text-xs font-bold text-slate-800">{{ $pay->receipt_no }} • {{ $pay->payment_date->format('d M Y') }}</div>
                                <div class="text-xs text-slate-500">{{ strtoupper($pay->payment_type) }} via {{ $pay->paymentMethod->name }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-emerald-700">{{ \App\Support\Format::rupiah($pay->amount) }}</span>
                                <a href="{{ route('print.payment', $pay) }}" target="_blank" title="Cetak Kwitansi / Bukti DP"
                                   class="w-8 h-8 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                                    <x-icon name="printer" class="w-4 h-4" />
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 py-2">Belum ada pembayaran masuk.</div>
                    @endforelse
                </div>
            </div>

            {{-- Riwayat Serah Terima Parsial --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-xs">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-slate-900 flex items-center gap-2"><x-icon name="package-check" class="w-4 h-4 text-emerald-600" /> Riwayat Serah Terima Perlengkapan</h2>
                    @if ($registration->equipment_status !== 'completed')
                        <a href="{{ route('handovers.create', ['registration_id' => $registration->id]) }}" title="Buat Serah Terima"
                           class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                            <x-icon name="plus" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
                <div class="space-y-2.5 text-xs">
                    @forelse ($registration->handovers as $ho)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="{{ asset('storage/' . $ho->photo_path) }}" alt="Bukti" class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0">
                                <div class="min-w-0">
                                    <a href="{{ route('handovers.show', $ho) }}" class="font-mono font-bold text-slate-900 hover:text-emerald-700">{{ $ho->handover_no }}</a>
                                    <div class="text-slate-500">{{ $ho->handover_date->format('d M Y H:i') }} • Petugas: {{ $ho->officer?->name ?? '-' }}</div>
                                    <div class="text-slate-700 truncate">{{ $ho->items->map(fn($i) => $i->equipmentItem->name . ' (' . $i->qty . ')')->join(', ') }}</div>
                                </div>
                            </div>
                            <a href="{{ route('print.handover', $ho) }}" target="_blank" title="Cetak Bukti Serah Terima PDF"
                               class="w-8 h-8 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                                <x-icon name="printer" class="w-4 h-4" />
                            </a>
                        </div>
                    @empty
                        <div class="text-slate-400 py-2">Belum ada riwayat pengambilan perlengkapan.</div>
                    @endforelse
                </div>
            </div>

            {{-- Riwayat Ganti Paket --}}
            @if ($registration->packageHistories->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-xs">
                    <h2 class="font-bold text-slate-900 text-sm flex items-center gap-2"><x-icon name="refresh" class="w-4 h-4 text-amber-600" /> Riwayat Ganti Paket</h2>
                    <div class="space-y-2.5 text-xs">
                        @foreach ($registration->packageHistories as $hist)
                            <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200">
                                <div class="font-semibold text-slate-800">{{ $hist->oldPackage->name }} → {{ $hist->newPackage->name }}</div>
                                <div class="text-slate-600 mt-0.5">Tagihan: {{ \App\Support\Format::rupiah($hist->old_total_price) }} → {{ \App\Support\Format::rupiah($hist->new_total_price) }}</div>
                                @if ($hist->reason)
                                    <div class="text-slate-500 italic mt-0.5">Alasan: {{ $hist->reason }}</div>
                                @endif
                                <div class="text-slate-400 mt-1">{{ $hist->changed_at->format('d M Y H:i') }} • oleh {{ $hist->changer?->name ?? '-' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Input / Tautkan Paspor --}}
    <div x-show="passportModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="passportModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2"><x-icon name="id-card" class="w-5 h-5 text-emerald-600" /> Input / Tautkan Paspor</h3>
                <button type="button" @click="passportModal = false" title="Tutup" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0"><x-icon name="x" class="w-4 h-4" /></button>
            </div>

            <form method="POST" action="{{ route('registrations.passport.attach', $registration) }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                @if ($registration->pilgrim->passports->isNotEmpty())
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold w-full">
                        <button type="button" @click="passportMode = 'existing'" class="flex-1 py-1.5 rounded-lg transition"
                                :class="passportMode === 'existing' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600'">
                            Pilih Paspor Ada
                        </button>
                        <button type="button" @click="passportMode = 'new'" class="flex-1 py-1.5 rounded-lg transition"
                                :class="passportMode === 'new' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600'">
                            + Paspor Baru
                        </button>
                    </div>
                @endif
                <input type="hidden" name="mode" :value="passportMode">

                <div x-show="passportMode === 'existing'" class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Pilih Paspor Jemaah</label>
                    <select name="pilgrim_passport_id" :disabled="passportMode !== 'existing'" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white font-mono">
                        @foreach ($registration->pilgrim->passports as $pp)
                            <option value="{{ $pp->id }}" @selected($registration->pilgrim_passport_id === $pp->id)>
                                {{ $pp->passport_number }} {{ $pp->is_active ? '(Aktif)' : '(Lama)' }} — Exp: {{ $pp->expiry_date?->format('d M Y') ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div x-show="passportMode === 'new'" x-cloak class="space-y-3"
                     x-data="{
                        ppScanning: false,
                        ppProgress: 0,
                        ppStatus: '',
                        ppPreview: '',
                        passport_number: '',
                        passport_name: '',
                        issuing_office: '',
                        issue_date: '',
                        expiry_date: '',
                        ktpName: @js($registration->pilgrim->full_name),
                        get hasNameMismatch() {
                            const a = (this.passport_name || '').trim().replace(/\s+/g, ' ').toUpperCase();
                            const b = (this.ktpName || '').trim().replace(/\s+/g, ' ').toUpperCase();
                            return a !== '' && b !== '' && a !== b;
                        },
                        async handlePassportSelect(event) {
                            const rawFile = event.target.files[0];
                            if (!rawFile) return;
                            this.ppPreview = URL.createObjectURL(rawFile);
                            this.ppScanning = true;
                            this.ppProgress = 5;
                            this.ppStatus = 'Membaca halaman paspor (OCR)...';
                            try {
                                const compressed = await window.compressImage(rawFile, 1400, 0.85);
                                const dt = new DataTransfer();
                                dt.items.add(compressed);
                                if (this.$refs.passportPhotoFile) this.$refs.passportPhotoFile.files = dt.files;
                                event.target.value = '';
                                const parsed = await window.scanPassportImage(compressed, (p) => { this.ppProgress = p; });
                                if (parsed.passport_number) this.passport_number = parsed.passport_number;
                                if (parsed.issuing_office) this.issuing_office = parsed.issuing_office;
                                if (parsed.issue_date) this.issue_date = parsed.issue_date;
                                if (parsed.expiry_date) this.expiry_date = parsed.expiry_date;
                                this.ppStatus = parsed.passport_number
                                    ? 'OCR selesai! Periksa kembali nomor & tanggal paspor.'
                                    : 'Foto tersimpan. Nomor paspor tidak terbaca otomatis, silakan ketik manual.';
                            } catch (e) {
                                this.ppStatus = 'OCR gagal, silakan ketik data paspor secara manual.';
                            } finally {
                                this.ppScanning = false;
                            }
                        }
                     }">
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-bold text-emerald-900">Scan OCR Paspor</div>
                                <div class="text-[11px] text-emerald-800">Foto langsung atau pilih dari galeri.</div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <input type="file" name="photo" x-ref="passportPhotoFile" :disabled="passportMode !== 'new'" class="hidden">
                                <label title="Foto Langsung Halaman Paspor (Kamera)"
                                       class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 cursor-pointer shrink-0 shadow-xs">
                                    <x-icon name="camera" class="w-4 h-4" />
                                    <input type="file" accept="image/*" capture="environment" class="hidden" @change="handlePassportSelect($event)">
                                </label>
                                <label title="Pilih Foto Paspor dari Galeri / File"
                                       class="w-9 h-9 rounded-xl bg-white border border-emerald-300 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 cursor-pointer shrink-0 shadow-xs">
                                    <x-icon name="image" class="w-4 h-4" />
                                    <input type="file" accept="image/*" class="hidden" @change="handlePassportSelect($event)">
                                </label>
                            </div>
                        </div>
                        <div x-show="ppScanning || ppStatus" x-cloak class="text-[11px] font-medium text-emerald-800"
                             x-text="ppScanning ? (ppStatus + ' ' + ppProgress + '%') : ppStatus"></div>
                        <template x-if="ppPreview">
                            <img :src="ppPreview" alt="Preview Paspor" class="w-full max-h-36 rounded-lg border border-emerald-200 object-contain bg-white p-1">
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Paspor Baru *</label>
                        <input type="text" name="passport_number" x-model="passport_number" :disabled="passportMode !== 'new'" :required="passportMode === 'new'" placeholder="C1234567"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tercetak di Paspor <span class="font-normal text-slate-400">(opsional — cek ejaan)</span></label>
                        <input type="text" name="passport_name" x-model="passport_name" :disabled="passportMode !== 'new'" placeholder="Kosongkan jika sama dengan KTP"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase">
                    </div>
                    <div x-show="hasNameMismatch" x-cloak class="p-2.5 rounded-xl bg-amber-50 border border-amber-300 text-xs text-amber-900 flex items-start gap-2">
                        <x-icon name="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5" />
                        <span><strong>Peringatan Beda Ejaan:</strong> Nama di Paspor (<strong x-text="passport_name"></strong>) berbeda dengan KTP (<strong>{{ $registration->pilgrim->full_name }}</strong>). Tetap bisa disimpan.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kantor Imigrasi</label>
                        <input type="text" name="issuing_office" x-model="issuing_office" :disabled="passportMode !== 'new'" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tgl Terbit</label>
                            <input type="date" name="issue_date" x-model="issue_date" :disabled="passportMode !== 'new'" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Berlaku Sampai</label>
                            <input type="date" name="expiry_date" x-model="expiry_date" :disabled="passportMode !== 'new'" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="passportModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-sm">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Simpan Paspor</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Ganti Paket (Reschedule) --}}
    <div x-show="switchModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.away="switchModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Ganti Paket (Reschedule)</h3>
                <p class="text-xs text-slate-500">Pembayaran yang sudah masuk ({{ \App\Support\Format::rupiah($registration->total_paid) }}) dan riwayat perlengkapan tetap terbawa. Sisa tagihan akan menyesuaikan harga paket baru.</p>
            </div>
            <form method="POST" action="{{ route('registrations.switch-package', $registration) }}" class="space-y-3.5">
                @csrf
                <input type="hidden" name="current_package_id" value="{{ $registration->package_id }}">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Paket Tujuan</label>
                    <select name="new_package_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        @foreach ($availablePackages as $ap)
                            <option value="{{ $ap->id }}">{{ $ap->name }} ({{ $ap->departure_date->format('d M Y') }} • {{ \App\Support\Format::rupiah($ap->base_price) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alasan Ganti Paket</label>
                    <textarea name="reason" rows="2" placeholder="Contoh: Jemaah meminta mundur jadwal karena cuti kerja" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="switchModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-sm">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700">Proses Ganti Paket</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Isi / Edit Surat Pernyataan Kesehatan --}}
    <div x-show="healthModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="healthModal = false">
        <div @click.outside="healthModal = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-start justify-between gap-3 bg-slate-50/70">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Surat Pernyataan Kesehatan Jemaah</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $registration->pilgrim->full_name }} • {{ $registration->package->name }} — Centang YA/TIDAK dan isi keterangan sesuai pernyataan jemaah.</p>
                </div>
                <button type="button" @click="healthModal = false" title="Tutup"
                        class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            <form method="POST" action="{{ route('registrations.health-declaration.save', $registration) }}" class="flex-1 flex flex-col overflow-hidden">
                @csrf
                <div class="flex-1 overflow-y-auto p-5 space-y-3">
                    @foreach ($healthQuestions as $qKey => $qMeta)
                        @php $ans = $healthAnswers[$qKey]; @endphp
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-2">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                <div class="text-xs font-semibold text-slate-800 leading-relaxed">{{ $loop->iteration }}. {{ $qMeta['label'] }}</div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <label class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 cursor-pointer">
                                        <input type="radio" name="health[{{ $qKey }}][answer]" value="ya" @checked($ans['answer'] === 'ya')
                                               class="w-4 h-4 text-emerald-600 border-slate-300">
                                        <span>YA</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 cursor-pointer">
                                        <input type="radio" name="health[{{ $qKey }}][answer]" value="tidak" @checked($ans['answer'] === 'tidak')
                                               class="w-4 h-4 text-slate-600 border-slate-300">
                                        <span>TIDAK</span>
                                    </label>
                                </div>
                            </div>
                            <input type="text" name="health[{{ $qKey }}][note]" value="{{ $ans['note'] }}"
                                   placeholder='Jelaskan jika jawabannya "{{ $qMeta['explain_on'] }}" (opsional)...'
                                   class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                        </div>
                    @endforeach
                </div>

                <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
                    <button type="button" @click="healthModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                        Batal
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1.5 cursor-pointer">
                            <x-icon name="check" class="w-4 h-4" />
                            <span>Simpan</span>
                        </button>
                        <button type="submit" name="and_print" value="1" formtarget="_blank"
                                class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 inline-flex items-center gap-1.5 cursor-pointer">
                            <x-icon name="printer" class="w-4 h-4" />
                            <span>Simpan &amp; Cetak Formulir</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Ubah Tipe Kamar --}}
    <div x-show="roomModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="roomModal = false">
        <div @click.outside="roomModal = false" class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full p-6 space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ubah Tipe Kamar</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $registration->pilgrim->full_name }} • Saat ini: <strong class="uppercase">{{ $registration->room_type }}</strong></p>
                </div>
                <button type="button" @click="roomModal = false" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <form method="POST" action="{{ route('registrations.room-type.update', $registration) }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Tipe Kamar Baru</label>
                    <select name="room_type" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white font-semibold">
                        <option value="quad" @selected($registration->room_type === 'quad')>Quad (Sekamar 4)</option>
                        <option value="triple" @selected($registration->room_type === 'triple')>Triple (Sekamar 3)</option>
                        <option value="double" @selected($registration->room_type === 'double')>Double (Sekamar 2)</option>
                        <option value="quint" @selected($registration->room_type === 'quint')>Quint (Sekamar 5)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Biaya Tambahan Upgrade (Rp) <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="upgrade_fee" data-rupiah value="0" placeholder="0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">
                    <p class="text-[11px] text-slate-500 mt-1">Biarkan <strong>0</strong> jika hanya koreksi tipe kamar tanpa mengubah tagihan. Isi nominal (misal 2.500.000) jika ingin menambah total tagihan jemaah.</p>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="roomModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1.5 cursor-pointer">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Simpan Tipe Kamar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

