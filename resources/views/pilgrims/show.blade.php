@extends('layouts.app')

@section('title', 'Profil Jemaah — ' . $pilgrim->full_name)
@section('page_title', $pilgrim->full_name)

@section('header_actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('registrations.create', ['pilgrim_id' => $pilgrim->id]) }}" title="Daftarkan ke Paket"
           class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
            <x-icon name="plus" class="w-5 h-5" />
        </a>
        <a href="{{ route('pilgrims.edit', $pilgrim) }}" title="Edit Profil Jemaah"
           class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
            <x-icon name="pencil" class="w-4 h-4" />
        </a>
        <a href="{{ route('pilgrims.index') }}" title="Kembali"
           class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
            <x-icon name="arrow-left" class="w-4 h-4" />
        </a>
    </div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kolom Kiri: Profil & KTP --}}
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-xs">
            <h2 class="font-bold text-slate-900">Identitas Pribadi</h2>
            <dl class="text-sm space-y-2">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">NIK</dt>
                    <dd class="font-mono font-semibold text-slate-900">{{ $pilgrim->nik }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">No. KK</dt>
                    <dd class="font-mono text-slate-800">{{ $pilgrim->no_kk ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Jenis Kelamin</dt>
                    <dd class="text-slate-800">{{ $pilgrim->gender === 'P' ? 'Perempuan' : 'Laki-laki' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">TTL / Usia</dt>
                    <dd class="text-slate-800 text-right">
                        {{ $pilgrim->birth_place ?? '-' }}, {{ $pilgrim->birth_date?->format('d M Y') ?? '-' }}
                        @if (! is_null($pilgrim->age))
                            <span class="text-xs font-semibold text-emerald-700">({{ $pilgrim->age }} th)</span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">No. HP</dt>
                    <dd class="text-slate-800">{{ $pilgrim->phone ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Pekerjaan</dt>
                    <dd class="text-slate-800">{{ $pilgrim->occupation ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Ayah / Ibu</dt>
                    <dd class="text-slate-800 text-right">{{ $pilgrim->father_name ?? '-' }} / {{ $pilgrim->mother_name ?? '-' }}</dd>
                </div>
                @if ($pilgrim->grandfather_name)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Nama Kakek</dt>
                        <dd class="text-slate-800">{{ $pilgrim->grandfather_name }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Riwayat Haji / Umroh</dt>
                    <dd class="text-slate-800">{{ str_replace('_', ' ', ucfirst($pilgrim->haji_history ?? 'belum')) }} / {{ str_replace('_', ' ', ucfirst($pilgrim->umroh_history ?? 'belum')) }}</dd>
                </div>
                @php $vStatus = $pilgrim->effectiveVaccineStatus(); @endphp
                <div class="flex justify-between items-center gap-2">
                    <dt class="text-slate-500">Status Vaksin</dt>
                    <dd>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $vStatus === 'aktif' ? 'bg-emerald-50 text-emerald-700' : ($vStatus === 'expired' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600') }}">
                            {{ $vStatus === 'aktif' ? 'Aktif' : ($vStatus === 'expired' ? 'Expired' : 'Belum Vaksin') }}
                        </span>
                        @if ($pilgrim->vaccine_expiry_date)
                            <span class="text-[11px] text-slate-400 ml-1">s/d {{ $pilgrim->vaccine_expiry_date->format('d M Y') }}</span>
                        @endif
                    </dd>
                </div>
                @if ($pilgrim->marital_status || $pilgrim->education)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Nikah / Pendidikan</dt>
                        <dd class="text-slate-800 text-right text-xs">{{ $pilgrim->marital_status ?? '-' }} • {{ $pilgrim->education ?? '-' }}</dd>
                    </div>
                @endif
                @if ($pilgrim->medical_history)
                    <div class="pt-2 border-t border-slate-100">
                        <dt class="text-rose-600 font-semibold text-xs mb-0.5">Riwayat Penyakit</dt>
                        <dd class="text-slate-800 text-xs">{{ $pilgrim->medical_history }}</dd>
                    </div>
                @endif
                <div class="pt-2 border-t border-slate-100">
                    <dt class="text-slate-500 text-xs mb-0.5">Alamat</dt>
                    <dd class="text-slate-800 text-xs">{{ $pilgrim->address ?? '-' }}</dd>
                </div>
            </dl>

            @if ($pilgrim->ktp_photo_path)
                <div class="pt-2">
                    <div class="text-xs font-semibold text-slate-500 mb-1.5">Foto KTP</div>
                    <img src="{{ asset('storage/' . $pilgrim->ktp_photo_path) }}" alt="KTP" class="w-full rounded-xl border border-slate-200 object-cover max-h-48">
                </div>
            @endif
        </div>

        @if ($familyMembers->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2 shadow-xs">
                <h2 class="font-bold text-slate-900 text-sm">Anggota Keluarga (No. KK Sama)</h2>
                @foreach ($familyMembers as $fm)
                    <a href="{{ route('pilgrims.show', $fm) }}" class="block p-2.5 rounded-xl bg-slate-50 hover:bg-emerald-50 text-sm font-medium text-slate-800">
                        {{ $fm->full_name }} <span class="text-xs text-slate-400 font-mono">({{ $fm->nik }})</span>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Saldo Tabungan Umroh Jemaah --}}
        <div class="bg-white rounded-2xl border border-indigo-200 p-5 space-y-3 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">Tabungan Umroh Jemaah</h2>
                    <div class="text-xl font-bold font-mono text-indigo-700 mt-0.5">{{ \App\Support\Format::rupiah($pilgrim->savings_balance) }}</div>
                </div>
                <a href="{{ route('payments.create', ['pilgrim_id' => $pilgrim->id]) }}" title="Setor Tabungan via Kwitansi"
                   class="w-9 h-9 rounded-xl bg-indigo-600 text-white inline-flex items-center justify-center hover:bg-indigo-700 shrink-0">
                    <x-icon name="plus" class="w-4 h-4" />
                </a>
            </div>
            @if ($pilgrim->savingLedgers->isNotEmpty())
                <div class="space-y-1.5 pt-2 border-t border-slate-100 max-h-48 overflow-y-auto text-xs">
                    @foreach ($pilgrim->savingLedgers as $sl)
                        <div class="flex items-start justify-between gap-2 py-1 border-b border-slate-100 last:border-0">
                            <div class="min-w-0">
                                <div class="text-slate-700 leading-snug">{{ $sl->description }}</div>
                                <div class="text-[10px] text-slate-400">{{ $sl->created_at->format('d M Y H:i') }} • Saldo: {{ \App\Support\Format::rupiah($sl->balance_after) }}</div>
                            </div>
                            <span class="font-mono font-bold shrink-0 {{ $sl->direction === 'in' ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $sl->direction === 'in' ? '+' : '-' }}{{ \App\Support\Format::rupiah($sl->amount) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-xs text-slate-400">Belum ada setoran tabungan.</div>
            @endif
        </div>
    </div>

    {{-- Kolom Kanan: Riwayat Paspor (Historical Tracking) & Riwayat Transaksi --}}
    <div class="lg:col-span-2 space-y-6" x-data="{ showAddPassport: false }">
        {{-- Historical Tracking Paspor --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900">Riwayat Paspor (Historical Tracking)</h2>
                    <p class="text-xs text-slate-500">Transaksi baru otomatis memakai paspor berstatus <strong>Aktif</strong>. Riwayat transaksi lama tetap terikat pada paspor saat itu.</p>
                </div>
                <button type="button" @click="showAddPassport = !showAddPassport" title="Tambah Paspor Baru"
                        class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                    <x-icon name="plus" class="w-4 h-4" />
                </button>
            </div>

            <form x-show="showAddPassport" x-cloak method="POST" action="{{ route('pilgrims.passports.store', $pilgrim) }}" enctype="multipart/form-data"
                  class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3"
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
                    ktpName: @js($pilgrim->full_name),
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
                @csrf
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-emerald-900">Scan OCR Paspor</div>
                            <div class="text-[11px] text-emerald-800">Foto langsung atau pilih dari galeri.</div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <input type="file" name="photo" x-ref="passportPhotoFile" class="hidden">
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
                        <img :src="ppPreview" alt="Preview Paspor" class="w-full max-h-40 rounded-lg border border-emerald-200 object-contain bg-white p-1">
                    </template>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Paspor *</label>
                        <input type="text" name="passport_number" x-model="passport_number" required placeholder="E9876543" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm uppercase font-mono bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tercetak di Paspor <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" name="passport_name" x-model="passport_name" placeholder="Kosongkan jika sama dengan KTP" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm uppercase bg-white">
                    </div>
                    <div x-show="hasNameMismatch" x-cloak class="sm:col-span-2 p-2.5 rounded-xl bg-amber-50 border border-amber-300 text-xs text-amber-800 flex items-start gap-2">
                        <x-icon name="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5" />
                        <span><strong>Peringatan Beda Ejaan:</strong> Nama di Paspor (<strong x-text="passport_name"></strong>) berbeda dengan Nama KTP (<strong>{{ $pilgrim->full_name }}</strong>). Tetap bisa disimpan.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kantor Imigrasi</label>
                        <input type="text" name="issuing_office" x-model="issuing_office" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Terbit</label>
                        <input type="date" name="issue_date" x-model="issue_date" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Berlaku Sampai</label>
                        <input type="date" name="expiry_date" x-model="expiry_date" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-emerald-600">
                    <span>Jadikan sebagai Paspor Aktif (otomatis menonaktifkan paspor sebelumnya)</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showAddPassport = false" class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold">Simpan Paspor</button>
                </div>
            </form>

            <div class="space-y-2.5">
                @forelse ($pilgrim->passports as $pp)
                    <div class="p-3.5 rounded-xl border {{ $pp->is_active ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 bg-white' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-slate-900">{{ $pp->passport_number }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $pp->is_active ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $pp->is_active ? 'Paspor Aktif' : 'Riwayat Lama' }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                Penerbit: {{ $pp->issuing_office ?? '-' }} • Berlaku s/d: {{ $pp->expiry_date?->format('d M Y') ?? '-' }}
                            </div>
                            @if ($pp->passport_name)
                                <div class="text-xs mt-1 {{ $pp->hasNameMismatch($pilgrim->full_name) ? 'text-amber-700 font-semibold' : 'text-slate-500' }}">
                                    Nama Paspor: {{ $pp->passport_name }}
                                    @if ($pp->hasNameMismatch($pilgrim->full_name))
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]">Beda Ejaan dari KTP</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5">
                            @if ($pp->photo_path)
                                <a href="{{ asset('storage/' . $pp->photo_path) }}" target="_blank" title="Lihat Foto Paspor"
                                   class="w-8 h-8 rounded-lg border border-slate-200 text-slate-600 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                                    <x-icon name="eye" class="w-4 h-4" />
                                </a>
                            @endif
                            @if (! $pp->is_active)
                                <form method="POST" action="{{ route('pilgrims.passports.activate', [$pilgrim, $pp]) }}">
                                    @csrf
                                    <button type="submit" title="Jadikan Paspor Aktif"
                                            class="w-8 h-8 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                                        <x-icon name="check" class="w-4 h-4" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-sm text-slate-400">Belum ada data paspor.</div>
                @endforelse
            </div>
        </div>

        {{-- Riwayat Transaksi / Keberangkatan --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-xs">
            <h2 class="font-bold text-slate-900">Riwayat Pendaftaran &amp; Keberangkatan</h2>

            @forelse ($pilgrim->registrations as $reg)
                <a href="{{ route('registrations.show', $reg) }}"
                   class="block p-4 rounded-xl border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/20 transition">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-mono text-xs text-slate-400">{{ $reg->registration_no }}</div>
                            <div class="font-bold text-slate-900">{{ $reg->package->name }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                Paspor dipakai: <span class="font-mono font-semibold text-slate-700">{{ $reg->passport?->passport_number ?? '-' }}</span>
                                • Kamar: {{ $reg->room_type }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-emerald-700 text-sm">{{ \App\Support\Format::rupiah($reg->total_price) }}</div>
                            <div class="text-xs text-slate-500">Sisa: {{ \App\Support\Format::rupiah($reg->remaining_balance) }}</div>
                        </div>
                    </div>
                </a>
            @empty
                <div class="py-6 text-center text-sm text-slate-400">Belum pernah mendaftar paket.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

