@extends('layouts.app')

@section('title', $pilgrim->exists ? 'Edit Jemaah' : 'Tambah Jemaah Baru')
@section('page_title', $pilgrim->exists ? 'Edit Data Jemaah' : 'Tambah Jemaah Baru')

@section('header_actions')
    <a href="{{ route('pilgrims.index') }}" title="Kembali"
       class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
        <x-icon name="arrow-left" class="w-4 h-4" />
    </a>
@endsection

@section('content')
<form method="POST"
      action="{{ $pilgrim->exists ? route('pilgrims.update', $pilgrim) : route('pilgrims.store') }}"
      enctype="multipart/form-data"
      class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start"
      x-data="{
        scanning: false,
        progress: 0,
        ocrStatus: '',
        previewUrl: @js($pilgrim->ktp_photo_path ? asset('storage/' . $pilgrim->ktp_photo_path) : ''),
        nik: @js(old('nik', $pilgrim->nik ?? '')),
        full_name: @js(old('full_name', $pilgrim->full_name ?? '')),
        birth_place: @js(old('birth_place', $pilgrim->birth_place ?? '')),
        birth_date: @js(old('birth_date', $pilgrim->birth_date?->format('Y-m-d') ?? '')),
        gender: @js(old('gender', $pilgrim->gender ?? 'L')),
        address: @js(old('address', $pilgrim->address ?? '')),
        async handleKtpSelect(event) {
            const rawFile = event.target.files[0];
            if (!rawFile) return;

            this.previewUrl = URL.createObjectURL(rawFile);
            this.scanning = true;
            this.progress = 5;
            this.ocrStatus = 'Membaca teks KTP di browser...';

            try {
                const compressed = await window.compressImage(rawFile, 1400, 0.85);
                const dt = new DataTransfer();
                dt.items.add(compressed);
                if (this.$refs.ktpFile) this.$refs.ktpFile.files = dt.files;
                event.target.value = '';

                const parsed = await window.scanKtpImage(compressed, (p) => { this.progress = p; });
                if (parsed.nik) this.nik = parsed.nik;
                if (parsed.full_name) this.full_name = parsed.full_name;
                if (parsed.birth_place) this.birth_place = parsed.birth_place;
                if (parsed.birth_date) this.birth_date = parsed.birth_date;
                if (parsed.gender) this.gender = parsed.gender;
                if (parsed.address) this.address = parsed.address;

                this.ocrStatus = 'Selesai membaca KTP! Silakan periksa & lengkapi data di bawah.';
            } catch (err) {
                this.ocrStatus = 'OCR gagal membaca otomatis, silakan isi data secara manual.';
            } finally {
                this.scanning = false;
            }
        }
      }">
    @csrf
    @if ($pilgrim->exists)
        @method('PUT')
    @endif

    {{-- KOLOM KIRI: Identitas & Paspor --}}
    <div class="xl:col-span-2 space-y-6">

    {{-- Identitas Jemaah --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <h2 class="font-bold text-slate-900">Data Pribadi Jemaah</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">NIK (16 Digit) *</label>
                <input type="text" name="nik" x-model="nik" inputmode="numeric" required maxlength="20" placeholder="3201xxxxxxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Kartu Keluarga (No. KK)</label>
                <input type="text" name="no_kk" value="{{ old('no_kk', $pilgrim->no_kk) }}" inputmode="numeric" maxlength="20" placeholder="Untuk pengelompokan keluarga"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap (Sesuai KTP) *</label>
                <input type="text" name="full_name" x-model="full_name" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Kelamin *</label>
                <select name="gender" x-model="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. HP / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone', $pilgrim->phone) }}" inputmode="tel" placeholder="0812xxxxxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tempat Lahir</label>
                <input type="text" name="birth_place" x-model="birth_place"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Lahir</label>
                <input type="date" name="birth_date" x-model="birth_date"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Lengkap</label>
                <textarea name="address" x-model="address" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Pekerjaan</label>
                <input type="text" name="occupation" value="{{ old('occupation', $pilgrim->occupation) }}" placeholder="Contoh: Pelajar / Wiraswasta / PNS"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Ayah Kandung</label>
                <input type="text" name="father_name" value="{{ old('father_name', $pilgrim->father_name) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Ibu Kandung</label>
                <input type="text" name="mother_name" value="{{ old('mother_name', $pilgrim->mother_name) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kakek</label>
                <input type="text" name="grandfather_name" value="{{ old('grandfather_name', $pilgrim->grandfather_name) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Sudah Pernah Haji</label>
                <select name="haji_history" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="belum" @selected(old('haji_history', $pilgrim->haji_history ?? 'belum') === 'belum')>Belum</option>
                    <option value="1_kali" @selected(old('haji_history', $pilgrim->haji_history) === '1_kali')>1 Kali</option>
                    <option value="2_kali" @selected(old('haji_history', $pilgrim->haji_history) === '2_kali')>2 Kali</option>
                    <option value="lebih_3_kali" @selected(old('haji_history', $pilgrim->haji_history) === 'lebih_3_kali')>Lebih dari 3 Kali</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Sudah Pernah Umroh</label>
                <select name="umroh_history" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="belum" @selected(old('umroh_history', $pilgrim->umroh_history ?? 'belum') === 'belum')>Belum</option>
                    <option value="1_kali" @selected(old('umroh_history', $pilgrim->umroh_history) === '1_kali')>1 Kali</option>
                    <option value="2_kali" @selected(old('umroh_history', $pilgrim->umroh_history) === '2_kali')>2 Kali</option>
                    <option value="lebih_3_kali" @selected(old('umroh_history', $pilgrim->umroh_history) === 'lebih_3_kali')>Lebih dari 3 Kali</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Riwayat Penyakit</label>
                <input type="text" name="medical_history" value="{{ old('medical_history', $pilgrim->medical_history) }}" placeholder="Kosongkan jika tidak ada (misal: Hipertensi / Diabetes)"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Tambahan</label>
                <input type="text" name="notes" value="{{ old('notes', $pilgrim->notes) }}" placeholder="Catatan khusus lainnya..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
    </div>

    {{-- Data Vaksin & Pelengkap SISKOPATUH (Opsional) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div>
            <h2 class="font-bold text-slate-900">Data Vaksin &amp; Kelengkapan SISKOPATUH <span class="text-xs font-normal text-slate-400">(opsional, bisa dilengkapi menyusul)</span></h2>
            <p class="text-xs text-slate-500">Dipakai untuk pemantauan status vaksin (aktif / expired) dan export otomatis <strong>Template SISKOPATUH Kemenag</strong>.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Vaksin</label>
                <select name="vaccine_status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="belum" @selected(old('vaccine_status', $pilgrim->vaccine_status ?? 'belum') === 'belum')>Belum Vaksin</option>
                    <option value="aktif" @selected(old('vaccine_status', $pilgrim->vaccine_status) === 'aktif')>Aktif / Lengkap</option>
                    <option value="expired" @selected(old('vaccine_status', $pilgrim->vaccine_status) === 'expired')>Kedaluwarsa (Expired)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis / Dosis Vaksin</label>
                <input type="text" name="vaccine_doses" value="{{ old('vaccine_doses', $pilgrim->vaccine_doses) }}" placeholder="Meningitis / Polio / Dosis 1-3"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Sertifikat / Buku Kuning</label>
                <input type="text" name="vaccine_certificate_no" value="{{ old('vaccine_certificate_no', $pilgrim->vaccine_certificate_no) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Vaksin</label>
                <input type="date" name="vaccine_date" value="{{ old('vaccine_date', $pilgrim->vaccine_date?->format('Y-m-d')) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Masa Berlaku Vaksin s/d</label>
                <input type="date" name="vaccine_expiry_date" value="{{ old('vaccine_expiry_date', $pilgrim->vaccine_expiry_date?->format('Y-m-d')) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kewarganegaraan</label>
                <select name="nationality" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="WNI" @selected(old('nationality', $pilgrim->nationality ?? 'WNI') === 'WNI')>WNI</option>
                    <option value="WNA" @selected(old('nationality', $pilgrim->nationality) === 'WNA')>WNA</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Pernikahan</label>
                <select name="marital_status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">-- Pilih --</option>
                    @foreach (['BELUM MENIKAH', 'MENIKAH', 'JANDA / DUDA'] as $ms)
                        <option value="{{ $ms }}" @selected(old('marital_status', $pilgrim->marital_status) === $ms)>{{ $ms }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pendidikan Terakhir</label>
                <select name="education" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">-- Pilih --</option>
                    @foreach (['TIDAK SEKOLAH', 'SD/MI', 'SMP/MTS', 'SMA/MA', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3'] as $edu)
                        <option value="{{ $edu }}" @selected(old('education', $pilgrim->education) === $edu)>{{ $edu }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon Rumah</label>
                <input type="text" name="home_phone" value="{{ old('home_phone', $pilgrim->home_phone) }}" placeholder="(021) xxxxx"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Provinsi</label>
                <input type="text" name="province" value="{{ old('province', $pilgrim->province) }}" placeholder="JAWA BARAT"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kabupaten / Kota</label>
                <input type="text" name="city" value="{{ old('city', $pilgrim->city) }}" placeholder="KAB. / KOTA ..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kecamatan</label>
                <input type="text" name="district" value="{{ old('district', $pilgrim->district) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase">
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kelurahan / Desa</label>
                <input type="text" name="village" value="{{ old('village', $pilgrim->village) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase">
            </div>
        </div>
    </div>

    @if (! $pilgrim->exists)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs"
             x-data="{
                ppScanning: false,
                ppProgress: 0,
                ppStatus: '',
                passport_number: @js(old('passport_number', '')),
                passport_name: @js(old('passport_name', '')),
                issuing_office: @js(old('issuing_office', '')),
                issue_date: @js(old('issue_date', '')),
                expiry_date: @js(old('expiry_date', '')),
                get hasPassportNameMismatch() {
                    const a = (this.passport_name || '').trim().replace(/\s+/g, ' ').toUpperCase();
                    const b = (this.full_name || '').trim().replace(/\s+/g, ' ').toUpperCase();
                    return a !== '' && b !== '' && a !== b;
                },
                async handlePassportSelect(event) {
                    const rawFile = event.target.files[0];
                    if (!rawFile) return;
                    this.ppScanning = true;
                    this.ppProgress = 5;
                    this.ppStatus = 'Membaca halaman paspor (OCR)...';
                    try {
                        const compressed = await window.compressImage(rawFile, 1400, 0.85);
                        event.target.value = '';
                        const parsed = await window.scanPassportImage(compressed, (p) => { this.ppProgress = p; });
                        if (parsed.passport_number) this.passport_number = parsed.passport_number;
                        if (parsed.issuing_office) this.issuing_office = parsed.issuing_office;
                        if (parsed.issue_date) this.issue_date = parsed.issue_date;
                        if (parsed.expiry_date) this.expiry_date = parsed.expiry_date;
                        this.ppStatus = parsed.passport_number
                            ? 'OCR paspor selesai! Periksa kembali hasil isian di bawah.'
                            : 'Nomor paspor tidak terbaca otomatis, silakan ketik manual.';
                    } catch (e) {
                        this.ppStatus = 'OCR gagal, silakan ketik data paspor secara manual.';
                    } finally {
                        this.ppScanning = false;
                    }
                }
             }">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-bold text-slate-900">Data Paspor Aktif <span class="text-xs font-normal text-slate-400">(opsional, bisa ditambah nanti)</span></h2>
                    <p class="text-xs text-slate-500">Bisa scan OCR paspor lewat kamera atau galeri. Paspor baru dapat ditambah di halaman profil tanpa menghapus riwayat lama.</p>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <label title="Foto Langsung Halaman Paspor (Kamera)"
                           class="w-9 h-9 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 cursor-pointer shrink-0 shadow-xs">
                        <x-icon name="camera" class="w-4 h-4" />
                        <input type="file" accept="image/*" capture="environment" class="hidden" @change="handlePassportSelect($event)">
                    </label>
                    <label title="Pilih Foto Paspor dari Galeri / File"
                           class="w-9 h-9 rounded-xl bg-white border border-emerald-300 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-50 cursor-pointer shrink-0 shadow-xs">
                        <x-icon name="image" class="w-4 h-4" />
                        <input type="file" accept="image/*" class="hidden" @change="handlePassportSelect($event)">
                    </label>
                </div>
            </div>
            <div x-show="ppScanning || ppStatus" x-cloak class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-medium text-emerald-800"
                 x-text="ppScanning ? (ppStatus + ' ' + ppProgress + '%') : ppStatus"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Paspor</label>
                    <input type="text" name="passport_number" x-model="passport_number" placeholder="C1234567" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase font-mono">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Tercetak di Paspor <span class="text-xs text-slate-400">(opsional)</span></label>
                    <input type="text" name="passport_name" x-model="passport_name" placeholder="Kosongkan jika sama dengan KTP" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase">
                </div>
                <div x-show="hasPassportNameMismatch" x-cloak class="sm:col-span-2 p-2.5 rounded-xl bg-amber-50 border border-amber-300 text-xs text-amber-800 flex items-start gap-2">
                    <x-icon name="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5" />
                    <span><strong>Peringatan Beda Ejaan:</strong> Nama di Paspor (<strong x-text="passport_name"></strong>) berbeda dengan Nama KTP (<strong x-text="full_name"></strong>). Proses tetap bisa dilanjutkan, namun pastikan sudah dikonfirmasi.</span>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kantor Imigrasi Penerbit</label>
                    <input type="text" name="issuing_office" x-model="issuing_office" placeholder="Imigrasi Jakarta Selatan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Terbit</label>
                    <input type="date" name="issue_date" x-model="issue_date" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Berlaku Sampai</label>
                    <input type="date" name="expiry_date" x-model="expiry_date" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </div>
    @endif

    </div> {{-- /KOLOM KIRI --}}

    {{-- KOLOM KANAN STICKY: OCR KTP, Preview & Tombol Simpan --}}
    <div class="xl:col-span-1 xl:sticky xl:top-20 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-emerald-900 text-sm">Scan OCR KTP</h2>
                        <p class="text-[11px] text-emerald-800">Foto langsung atau pilih dari galeri.</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <input type="file" name="ktp_photo" x-ref="ktpFile" class="hidden">
                        <label title="Foto Langsung KTP (Kamera)"
                               class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 cursor-pointer shrink-0 shadow-xs">
                            <x-icon name="camera" class="w-5 h-5" />
                            <input type="file" accept="image/*" capture="environment" class="hidden" @change="handleKtpSelect($event)">
                        </label>
                        <label title="Pilih Foto KTP dari Galeri / File"
                               class="w-10 h-10 rounded-xl bg-white border border-emerald-300 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 cursor-pointer shrink-0 shadow-xs">
                            <x-icon name="image" class="w-5 h-5" />
                            <input type="file" accept="image/*" class="hidden" @change="handleKtpSelect($event)">
                        </label>
                    </div>
                </div>

                <div x-show="scanning" x-cloak class="space-y-1.5">
                    <div class="flex justify-between text-xs font-semibold text-emerald-800">
                        <span x-text="ocrStatus"></span>
                        <span x-text="progress + '%'"></span>
                    </div>
                    <div class="w-full h-2 bg-emerald-200 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-600 transition-all" :style="'width: ' + progress + '%'"></div>
                    </div>
                </div>

                <div x-show="!scanning && ocrStatus" x-cloak class="text-xs font-medium text-emerald-800" x-text="ocrStatus"></div>

                <template x-if="previewUrl">
                    <img :src="previewUrl" alt="Preview KTP" class="w-full max-h-56 rounded-xl border border-emerald-200 object-contain bg-white p-1">
                </template>
                <div x-show="!previewUrl" class="py-6 text-center text-xs text-emerald-700/70 border border-dashed border-emerald-300 rounded-xl bg-white/60">
                    Preview KTP tampil di sini
                </div>
            </div>

            <div class="space-y-2">
                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                    Simpan Data Jemaah
                </button>
                <a href="{{ route('pilgrims.index') }}" class="block w-full text-center py-2.5 px-4 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>
@endsection

