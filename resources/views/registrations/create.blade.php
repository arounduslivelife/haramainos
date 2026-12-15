@extends('layouts.app')

@section('title', 'Registrasi Jemaah Baru')
@section('page_title', 'Registrasi Jemaah')

@section('header_actions')
    <a href="{{ route('registrations.index') }}" title="Kembali"
       class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
        <x-icon name="arrow-left" class="w-4 h-4" />
    </a>
@endsection

@section('content')
<form method="POST" action="{{ route('registrations.store') }}" enctype="multipart/form-data"
      class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start"
      x-data="{
        packages: @js($packagesJson),
        stockedCatalog: @js($stockedJson),
        nonStocked: @js($nonStockedJson),
        registrationMode: @js(old('registration_mode', 'package')),
        packageId: @js(old('package_id', $packages->first()?->id ?? '')),
        selectedAddons: @js(array_map('strval', old('addon_items', []))),
        discountStr: @js(old('discount_amount', '0')),
        savingsBalance: @js((float) ($preselectedPilgrim?->savings_balance ?? 0)),
        useSavings: false,
        useSavingsStr: '0',

        // Unified Pilgrim fields by NIK + OCR KTP
        scanning: false,
        progress: 0,
        ocrStatus: '',
        checkingNik: false,
        nikStatus: @js($preselectedPilgrim ? 'found' : ''),
        activePassportInfo: @js($preselectedPilgrim?->activePassport ? ($preselectedPilgrim->activePassport->passport_number . ($preselectedPilgrim->activePassport->expiry_date ? ' (Exp: ' . $preselectedPilgrim->activePassport->expiry_date->format('d M Y') . ')' : '')) : ''),
        nikTimer: null,
        searchResults: [],
        searchOpenFor: '',
        searchTimer: null,

        nik: @js(old('nik', $preselectedPilgrim?->nik ?? '')),
        no_kk: @js(old('no_kk', $preselectedPilgrim?->no_kk ?? '')),
        full_name: @js(old('full_name', $preselectedPilgrim?->full_name ?? '')),
        birth_place: @js(old('birth_place', $preselectedPilgrim?->birth_place ?? '')),
        birth_date: @js(old('birth_date', $preselectedPilgrim?->birth_date?->format('Y-m-d') ?? '')),
        gender: @js(old('gender', $preselectedPilgrim?->gender ?? 'L')),
        phone: @js(old('phone', $preselectedPilgrim?->phone ?? '')),
        address: @js(old('address', $preselectedPilgrim?->address ?? '')),
        occupation: @js(old('occupation', $preselectedPilgrim?->occupation ?? '')),
        father_name: @js(old('father_name', $preselectedPilgrim?->father_name ?? '')),
        mother_name: @js(old('mother_name', $preselectedPilgrim?->mother_name ?? '')),
        grandfather_name: @js(old('grandfather_name', $preselectedPilgrim?->grandfather_name ?? '')),
        haji_history: @js(old('haji_history', $preselectedPilgrim?->haji_history ?? 'belum')),
        umroh_history: @js(old('umroh_history', $preselectedPilgrim?->umroh_history ?? 'belum')),
        medical_history: @js(old('medical_history', $preselectedPilgrim?->medical_history ?? '')),

        get selectedPackage() {
            return this.packages[this.packageId] || null;
        },
        get applicableEquipments() {
            const pkg = this.selectedPackage;
            const pkgEqMap = pkg && pkg.equipments ? pkg.equipments : {};
            const hasPkgConfig = Object.keys(pkgEqMap).length > 0;

            return this.stockedCatalog.filter((item) => {
                if (hasPkgConfig) {
                    const cfg = pkgEqMap[item.id];
                    if (!cfg) return false;
                    const tg = (cfg.target_gender && cfg.target_gender !== 'all')
                        ? cfg.target_gender
                        : (item.target_gender || 'all');
                    return tg === 'all' || tg === this.gender;
                }
                const tg = item.target_gender || 'all';
                return tg === 'all' || tg === this.gender;
            }).map((item) => {
                const cfg = pkgEqMap[item.id];
                const effectiveGender = (cfg && cfg.target_gender && cfg.target_gender !== 'all')
                    ? cfg.target_gender
                    : (item.target_gender || 'all');
                return {
                    ...item,
                    default_qty: cfg ? (cfg.qty || 1) : 1,
                    effective_gender: effectiveGender,
                };
            });
        },
        get basePrice() {
            return this.selectedPackage ? Number(this.selectedPackage.base_price) : 0;
        },
        get addonPrice() {
            return this.selectedAddons.reduce((sum, id) => {
                const item = this.nonStocked[id];
                return sum + (item ? Number(item.selling_price) : 0);
            }, 0);
        },
        get discountVal() {
            const digits = String(this.discountStr || '0').replace(/\D/g, '');
            return Number(digits || 0);
        },
        get totalPrice() {
            return Math.max(0, this.basePrice + this.addonPrice - this.discountVal);
        },
        formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        },
        applyPilgrimData(p) {
            this.nikStatus = 'found';
            this.nik = p.nik || this.nik;
            this.full_name = p.full_name || '';
            this.no_kk = p.no_kk || '';
            this.gender = p.gender || 'L';
            this.birth_place = p.birth_place || '';
            this.birth_date = p.birth_date || '';
            this.phone = p.phone || '';
            this.address = p.address || '';
            this.occupation = p.occupation || '';
            this.father_name = p.father_name || '';
            this.mother_name = p.mother_name || '';
            this.grandfather_name = p.grandfather_name || '';
            this.haji_history = p.haji_history || 'belum';
            this.umroh_history = p.umroh_history || 'belum';
            this.medical_history = p.medical_history || '';
            this.savingsBalance = Number(p.savings_balance || 0);
            this.useSavings = false;
            this.useSavingsStr = '0';
            if (p.active_passport) {
                const pp = p.active_passport;
                this.activePassportInfo = pp.passport_number + (pp.expiry_date ? ' (Exp: ' + pp.expiry_date + ')' : '');
            } else {
                this.activePassportInfo = '';
            }
        },
        scheduleLiveSearch(source, query) {
            clearTimeout(this.searchTimer);
            const q = String(query || '').trim();
            if (q.length < 2) {
                if (this.searchOpenFor === source) {
                    this.searchResults = [];
                    this.searchOpenFor = '';
                }
                return;
            }
            this.searchTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route('pilgrims.search') }}?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    this.searchResults = Array.isArray(data.results) ? data.results : [];
                    this.searchOpenFor = this.searchResults.length > 0 ? source : '';
                } catch (e) {
                    this.searchResults = [];
                    this.searchOpenFor = '';
                }
            }, 220);
        },
        selectSearchResult(p) {
            this.applyPilgrimData(p);
            this.searchResults = [];
            this.searchOpenFor = '';
        },
        scheduleNikLookup() {
            clearTimeout(this.nikTimer);
            const digits = String(this.nik || '').replace(/\D/g, '');
            if (digits.length < 6) {
                this.nikStatus = '';
                this.activePassportInfo = '';
                return;
            }
            this.nikTimer = setTimeout(() => this.lookupNik(), 350);
        },
        async lookupNik() {
            const digits = String(this.nik || '').replace(/\D/g, '');
            if (digits.length < 6) return;
            this.checkingNik = true;
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 10000);
            try {
                const res = await fetch('{{ route('pilgrims.lookup-nik') }}?nik=' + encodeURIComponent(digits), {
                    headers: { 'Accept': 'application/json' },
                    signal: controller.signal
                });
                const data = await res.json();
                if (data.found && data.pilgrim) {
                    this.applyPilgrimData(data.pilgrim);
                } else {
                    this.nikStatus = 'new';
                    this.activePassportInfo = '';
                    this.savingsBalance = 0;
                    this.useSavings = false;
                    this.useSavingsStr = '0';
                }
            } catch (e) {
                this.nikStatus = '';
            } finally {
                clearTimeout(timer);
                this.checkingNik = false;
            }
        },
        async handleKtpSelect(event) {
            const rawFile = event.target.files[0];
            if (!rawFile) return;
            this.scanning = true;
            this.progress = 5;
            this.ocrStatus = 'Membaca KTP di browser...';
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
                if (this.nik) {
                    this.ocrStatus = 'Selesai membaca KTP. Mengecek NIK di database...';
                    await this.lookupNik();
                    if (this.nikStatus === 'found') {
                        this.ocrStatus = 'Selesai! Jemaah ditemukan di database & data otomatis dimuat.';
                    } else if (this.nikStatus === 'new') {
                        this.ocrStatus = 'Selesai membaca KTP! Silakan periksa & lengkapi data di bawah.';
                    } else {
                        this.ocrStatus = 'Selesai membaca KTP! Cek otomatis NIK gagal/timeout, silakan periksa manual.';
                    }
                } else {
                    this.ocrStatus = 'Selesai membaca KTP, namun NIK tidak terbaca otomatis. Silakan ketik NIK secara manual.';
                }
            } catch (e) {
                this.ocrStatus = 'OCR gagal, silakan ketik NIK dan data secara manual.';
            } finally {
                this.scanning = false;
            }
        }
      }">
    @csrf

    {{-- KOLOM KIRI: Langkah 1 s/d 5 --}}
    <div class="xl:col-span-2 space-y-6">

    {{-- STEP 1: Pilih Paket atau Belum Pilih Paket (Tabungan) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div class="flex items-start gap-2.5">
            <span class="w-7 h-7 mt-0.5 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
            <div>
                <h2 class="font-bold text-slate-900">Status Pilihan Paket</h2>
                <p class="text-xs text-slate-500">Pilih paket keberangkatan sekarang, atau daftarkan dulu sebagai <strong>Tabungan Umroh</strong> jika jemaah belum menentukan paket.</p>
            </div>
        </div>

        <input type="hidden" name="registration_mode" :value="registrationMode">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <button type="button" @click="registrationMode = 'package'"
                    class="p-3.5 rounded-xl border text-left transition cursor-pointer"
                    :class="registrationMode === 'package' ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-200/70' : 'border-slate-200 hover:bg-slate-50'">
                <div class="font-bold text-sm text-slate-900">Pilih Paket Sekarang</div>
                <div class="text-xs text-slate-500 mt-0.5">Langsung daftar ke jadwal keberangkatan, perlengkapan &amp; dokumen.</div>
            </button>
            <button type="button" @click="registrationMode = 'savings_only'"
                    class="p-3.5 rounded-xl border text-left transition cursor-pointer"
                    :class="registrationMode === 'savings_only' ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200/70' : 'border-slate-200 hover:bg-slate-50'">
                <div class="font-bold text-sm text-slate-900">Belum Pilih Paket (Tabungan)</div>
                <div class="text-xs text-slate-500 mt-0.5">Simpan data jemaah dulu — pembayaran/DP otomatis masuk ke <strong>Tabungan Jemaah</strong>.</div>
            </button>
        </div>

        <div x-show="registrationMode === 'package'" class="space-y-3 pt-1">
            @if ($packages->isEmpty())
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                    Belum ada paket berstatus <strong>Buka Pendaftaran</strong>. Anda tetap bisa memilih <strong>Belum Pilih Paket (Tabungan)</strong> atau buat paket di <a href="{{ route('packages.create') }}" class="underline font-semibold">Master Paket</a>.
                </div>
            @else
                <select name="package_id" x-model="packageId" :required="registrationMode === 'package'" :disabled="registrationMode !== 'package'"
                        class="w-full px-3.5 py-3 rounded-xl border border-slate-300 text-sm font-medium bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}">
                            {{ $pkg->code }} — {{ $pkg->name }} (Berangkat {{ $pkg->departure_date->format('d M Y') }} • {{ \App\Support\Format::rupiah($pkg->base_price) }})
                        </option>
                    @endforeach
                </select>

                <div x-show="selectedPackage" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 flex flex-wrap gap-x-6 gap-y-1">
                    <span>Berangkat: <strong class="text-slate-800" x-text="selectedPackage?.departure_date"></strong></span>
                    <span>Kamar Bawaan: <strong class="text-slate-800 uppercase" x-text="selectedPackage?.default_room_type"></strong></span>
                    <span>Harga Dasar: <strong class="text-emerald-700" x-text="formatRp(basePrice)"></strong></span>
                </div>
            @endif
        </div>

        <div x-show="registrationMode === 'savings_only'" x-cloak class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-800 flex items-start gap-2">
            <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5" />
            <span>Data pribadi &amp; paspor jemaah akan tersimpan. Setelah klik <strong>Simpan</strong>, Anda langsung diarahkan ke menu <strong>Kwitansi</strong> jika ingin mencatat setoran tabungan awal.</span>
        </div>
    </div>

    {{-- STEP 2: Data Jemaah Berdasarkan NIK --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                <div>
                    <h2 class="font-bold text-slate-900">Data Jemaah &amp; Paspor</h2>
                    <p class="text-xs text-slate-500">Masukkan <strong>NIK</strong> atau pindai KTP — jemaah yang sudah terdaftar akan terisi otomatis.</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <input type="file" name="ktp_photo" x-ref="ktpFile" class="hidden">
                <label title="Foto Langsung KTP (Kamera)"
                       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 cursor-pointer shrink-0 shadow-xs">
                    <x-icon name="camera" class="w-5 h-5" />
                    <input type="file" accept="image/*" capture="environment" class="hidden" @change="handleKtpSelect($event)">
                </label>
                <label title="Pilih Foto KTP dari Galeri / File"
                       class="w-10 h-10 rounded-xl bg-white border border-emerald-300 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-50 cursor-pointer shrink-0 shadow-xs">
                    <x-icon name="image" class="w-5 h-5" />
                    <input type="file" accept="image/*" class="hidden" @change="handleKtpSelect($event)">
                </label>
            </div>
        </div>

        <div x-show="scanning || ocrStatus" x-cloak class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-medium text-emerald-800"
             x-text="scanning ? (ocrStatus + ' ' + progress + '%') : ocrStatus"></div>

        <div class="space-y-2 relative" @click.outside="if (searchOpenFor === 'nik') searchOpenFor = ''">
            <label class="block text-xs font-semibold text-slate-700">NIK Jemaah (16 Digit) *</label>
            <div class="flex gap-2">
                <input type="text" name="nik" x-model="nik"
                       @input="scheduleNikLookup(); scheduleLiveSearch('nik', nik)"
                       @focus="if (nik.length >= 2) scheduleLiveSearch('nik', nik)"
                       @blur="lookupNik()"
                       required inputmode="numeric" maxlength="20" autocomplete="off"
                       placeholder="Ketik sebagian NIK untuk cari cepat..."
                       class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono font-bold focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                <button type="button" @click="lookupNik()" :disabled="checkingNik" title="Cek NIK"
                        class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                    <x-icon name="search" class="w-4 h-4" />
                </button>
            </div>

            {{-- Live Search Dropdown dari NIK --}}
            <div x-show="searchOpenFor === 'nik' && searchResults.length > 0" x-cloak
                 class="absolute left-0 right-12 top-full mt-1 z-30 bg-white rounded-xl border border-slate-200 shadow-lg max-h-60 overflow-y-auto divide-y divide-slate-100">
                <template x-for="item in searchResults" :key="'nik-' + item.id">
                    <button type="button" @click="selectSearchResult(item)"
                            class="w-full text-left px-3.5 py-2.5 hover:bg-emerald-50 flex items-center justify-between gap-3 transition cursor-pointer">
                        <div class="min-w-0">
                            <div class="font-bold text-xs text-slate-900 truncate" x-text="item.full_name"></div>
                            <div class="font-mono text-[11px] text-slate-500" x-text="'NIK: ' + item.nik + (item.phone ? ' • ' + item.phone : '')"></div>
                        </div>
                        <div class="shrink-0 text-right">
                            <span x-show="item.savings_balance > 0"
                                  class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold font-mono"
                                  x-text="'Tabungan ' + formatRp(item.savings_balance)"></span>
                            <span x-show="item.active_passport"
                                  class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-mono font-semibold"
                                  x-text="item.active_passport ? item.active_passport.passport_number : ''"></span>
                        </div>
                    </button>
                </template>
            </div>

            <div x-show="nikStatus === 'found'" x-cloak class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="check" class="w-4 h-4" />
                    <strong>Jemaah sudah terdaftar.</strong> Data pribadi &amp; paspor aktif otomatis dimuat.
                </span>
                <span x-show="activePassportInfo" class="font-mono font-bold bg-white px-2 py-0.5 rounded border border-emerald-200" x-text="'Paspor Aktif: ' + activePassportInfo"></span>
            </div>

            <div x-show="nikStatus === 'new'" x-cloak class="p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-800 flex items-center gap-1.5">
                <x-icon name="info" class="w-4 h-4 shrink-0" />
                <span>NIK belum terdaftar — <strong>Jemaah baru</strong> akan otomatis dibuat saat transaksi disimpan.</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
            <div class="sm:col-span-2 relative" @click.outside="if (searchOpenFor === 'name') searchOpenFor = ''">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap (Sesuai KTP) *</label>
                <input type="text" name="full_name" x-model="full_name"
                       @input="scheduleLiveSearch('name', full_name)"
                       @focus="if (full_name.length >= 2) scheduleLiveSearch('name', full_name)"
                       autocomplete="off" required
                       placeholder="Ketik nama untuk cari jemaah terdaftar atau isi nama baru..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-medium focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">

                {{-- Live Search Dropdown dari Nama --}}
                <div x-show="searchOpenFor === 'name' && searchResults.length > 0" x-cloak
                     class="absolute left-0 right-0 top-full mt-1 z-30 bg-white rounded-xl border border-slate-200 shadow-lg max-h-60 overflow-y-auto divide-y divide-slate-100">
                    <template x-for="item in searchResults" :key="'name-' + item.id">
                        <button type="button" @click="selectSearchResult(item)"
                                class="w-full text-left px-3.5 py-2.5 hover:bg-emerald-50 flex items-center justify-between gap-3 transition cursor-pointer">
                            <div class="min-w-0">
                                <div class="font-bold text-xs text-slate-900 truncate" x-text="item.full_name"></div>
                                <div class="font-mono text-[11px] text-slate-500" x-text="'NIK: ' + item.nik + (item.phone ? ' • ' + item.phone : '')"></div>
                            </div>
                            <div class="shrink-0 text-right">
                                <span x-show="item.savings_balance > 0"
                                      class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold font-mono"
                                      x-text="'Tabungan ' + formatRp(item.savings_balance)"></span>
                                <span x-show="item.active_passport"
                                      class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-mono font-semibold"
                                      x-text="item.active_passport ? item.active_passport.passport_number : ''"></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">No. KK (Opsional)</label>
                <input type="text" name="no_kk" x-model="no_kk" inputmode="numeric" placeholder="Untuk pengelompokan keluarga" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WA</label>
                <input type="text" name="phone" x-model="phone" inputmode="tel" placeholder="0812xxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin *</label>
                <select name="gender" x-model="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                    <input type="text" name="birth_place" x-model="birth_place" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tgl Lahir</label>
                    <input type="date" name="birth_date" x-model="birth_date" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat</label>
                <textarea name="address" x-model="address" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pekerjaan</label>
                <input type="text" name="occupation" x-model="occupation" placeholder="Contoh: Pelajar / Wiraswasta" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Ayah Kandung</label>
                <input type="text" name="father_name" x-model="father_name" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Ibu Kandung</label>
                <input type="text" name="mother_name" x-model="mother_name" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kakek</label>
                <input type="text" name="grandfather_name" x-model="grandfather_name" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Sudah Pernah Haji</label>
                <select name="haji_history" x-model="haji_history" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="belum">Belum</option>
                    <option value="1_kali">1 Kali</option>
                    <option value="2_kali">2 Kali</option>
                    <option value="lebih_3_kali">Lebih dari 3 Kali</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Sudah Pernah Umroh</label>
                <select name="umroh_history" x-model="umroh_history" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="belum">Belum</option>
                    <option value="1_kali">1 Kali</option>
                    <option value="2_kali">2 Kali</option>
                    <option value="lebih_3_kali">Lebih dari 3 Kali</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Riwayat Penyakit <span class="font-normal text-slate-400">(kosongkan jika tidak ada)</span></label>
                <input type="text" name="medical_history" x-model="medical_history" placeholder="Contoh: Hipertensi / Diabetes / Asma" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>

        {{-- Mahrom, Kursi Roda & Referensi (Generik) --}}
        <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Mahrom</label>
                <input type="text" name="mahrom_name" value="{{ old('mahrom_name') }}" placeholder="Nama pendamping / mahrom" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Hubungan Mahrom</label>
                <select name="mahrom_relation" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">-- Pilih Hubungan --</option>
                    <option value="Orang Tua" @selected(old('mahrom_relation') === 'Orang Tua')>Orang Tua</option>
                    <option value="Anak" @selected(old('mahrom_relation') === 'Anak')>Anak</option>
                    <option value="Suami/Istri" @selected(old('mahrom_relation') === 'Suami/Istri')>Suami / Istri</option>
                    <option value="Mertua/Menantu" @selected(old('mahrom_relation') === 'Mertua/Menantu')>Mertua / Menantu</option>
                    <option value="Saudara" @selected(old('mahrom_relation') === 'Saudara')>Saudara</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Referensi / Sumber Informasi</label>
                <select name="referral_source" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">-- Pilih Sumber Referensi --</option>
                    <option value="Media Sosial" @selected(old('referral_source') === 'Media Sosial')>Media Sosial</option>
                    <option value="Alumni Jemaah" @selected(old('referral_source') === 'Alumni Jemaah')>Alumni Jemaah</option>
                    <option value="Tetangga / Kerabat Dekat" @selected(old('referral_source') === 'Tetangga / Kerabat Dekat')>Tetangga / Kerabat Dekat</option>
                    <option value="Agen / Marketing" @selected(old('referral_source') === 'Agen / Marketing')>Agen / Marketing</option>
                    <option value="Lainnya" @selected(old('referral_source') === 'Lainnya')>Lainnya</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perekomendasi / Agen <span class="font-normal text-slate-400">(opsional)</span></label>
                <input type="text" name="referral_name" value="{{ old('referral_name') }}" placeholder="Nama alumni / kerabat / agen" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="needs_wheelchair" value="1" @checked(old('needs_wheelchair')) class="w-4 h-4 rounded border-slate-300 text-emerald-600">
                    <span>Jemaah membutuhkan layanan Kursi Roda</span>
                </label>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 space-y-2.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Input / Ganti Paspor Aktif <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="new_passport_number" value="{{ old('new_passport_number') }}" placeholder="Nomor paspor baru"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm uppercase font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Masa Berlaku Paspor Baru</label>
                    <input type="date" name="new_passport_expiry" value="{{ old('new_passport_expiry') }}"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>

            <div x-show="activePassportInfo" x-cloak class="flex items-start gap-1.5 text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2">
                <x-icon name="info" class="w-3.5 h-3.5 shrink-0 mt-0.5" />
                <span>Kosongkan kolom ini untuk tetap memakai paspor aktif terdaftar (<strong class="font-mono" x-text="activePassportInfo"></strong>). Isi hanya jika jemaah ganti/perpanjang paspor baru.</span>
            </div>
            <div x-show="!activePassportInfo" class="flex items-start gap-1.5 text-[11px] font-medium text-slate-600 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <x-icon name="info" class="w-3.5 h-3.5 shrink-0 mt-0.5 text-slate-400" />
                <span>Kosongkan jika jemaah belum punya paspor (bisa diinput nanti saat paspor sudah terbit), atau kosongkan untuk otomatis memakai paspor aktif dari Data Jemaah.</span>
            </div>
        </div>
    </div>

    {{-- STEP 3 s/d 5: Hanya tampil jika memilih Paket --}}
    <div x-show="registrationMode === 'package'" class="space-y-6">

    {{-- STEP 3: Kustomisasi Perlengkapan (Otomatis Terfilter Berdasarkan Paket & Jenis Kelamin) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">3</span>
                <div>
                    <h2 class="font-bold text-slate-900">Kustomisasi Perlengkapan Jemaah</h2>
                    <p class="text-xs text-slate-500">Daftar di bawah otomatis menyesuaikan <strong>Paket</strong> &amp; <strong>Jenis Kelamin</strong>. HPP hanya dibebankan pada barang <strong>Stok Perusahaan</strong>.</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold"
                  x-text="gender === 'P' ? 'Filter: Jemaah Perempuan' : 'Filter: Jemaah Laki-laki'"></span>
        </div>

        <div class="space-y-2.5">
            <template x-for="item in applicableEquipments" :key="item.id">
                <div class="p-3 rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-sm text-slate-800" x-text="item.name"></span>
                            <span x-show="item.effective_gender !== 'all'"
                                  class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold"
                                  x-text="item.effective_gender === 'L' ? 'Khusus Laki-laki' : 'Khusus Perempuan'"></span>
                        </div>
                        <div class="text-xs text-slate-400" x-text="'Stok: ' + item.stock_qty + ' pcs • HPP: ' + formatRp(item.avg_hpp)"></div>
                    </div>
                    <div class="flex items-center gap-2">
                        <select :name="'equipment_ownership[' + item.id + ']'" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                            <option value="company">Stok Perusahaan (Kena HPP)</option>
                            <option value="self">Milik Sendiri (Tanpa HPP)</option>
                        </select>
                        <input type="number" :name="'equipment_qty[' + item.id + ']'" min="1" :value="item.default_qty"
                               class="w-16 px-2 py-2 rounded-xl border border-slate-300 text-xs text-center">
                    </div>
                </div>
            </template>
            <div x-show="applicableEquipments.length === 0" x-cloak class="p-4 rounded-xl bg-slate-50 text-center text-xs text-slate-500">
                Tidak ada perlengkapan bawaan yang diatur untuk paket dan jenis kelamin ini.
            </div>
        </div>
    </div>

    {{-- STEP 4: Komponen Upgradable (Kamar & Layanan Lain) & Diskon --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5 shadow-xs">
        <div class="flex items-start gap-2.5">
            <span class="w-7 h-7 mt-0.5 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">4</span>
            <div>
                <h2 class="font-bold text-slate-900">Upgrade Kamar / Layanan Upgradable &amp; Diskon</h2>
                <p class="text-xs text-slate-500">Visa &amp; paspor sudah termasuk harga paket. Centang komponen upgradable di bawah hanya jika jemaah meminta tambahan.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            @foreach ($nonStockedItems as $ns)
                <label class="p-3.5 rounded-xl border cursor-pointer transition flex items-center justify-between gap-3"
                       :class="selectedAddons.includes('{{ $ns->id }}') ? 'border-indigo-500 bg-indigo-50/70' : 'border-slate-200 bg-slate-50/40 hover:bg-slate-50'">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <input type="checkbox" name="addon_items[]" value="{{ $ns->id }}" x-model="selectedAddons"
                               class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 shrink-0">
                        <span class="text-sm font-semibold text-slate-800 truncate">{{ $ns->name }}</span>
                    </div>
                    <span class="font-mono text-xs font-bold text-indigo-700 shrink-0">+ {{ \App\Support\Format::rupiah($ns->selling_price) }}</span>
                </label>
            @endforeach
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Diskon / Penyesuaian Harga Owner (Rp)</label>
                <input type="text" name="discount_amount" data-rupiah x-model="discountStr"
                       @input="discountStr = window.formatRupiahInput($event.target.value)"
                       placeholder="0"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Transaksi <span class="text-xs text-slate-400">(opsional)</span></label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Diskon khusus keluarga / rekomendasi owner"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>
    </div>

    {{-- STEP 5: Dokumen Persyaratan (Diurus Perusahaan vs Sudah Punya) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div class="flex items-start gap-2.5">
            <span class="w-7 h-7 mt-0.5 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">5</span>
            <div>
                <h2 class="font-bold text-slate-900">Dokumen Persyaratan (Include Harga Paket)</h2>
                <p class="text-xs text-slate-500">Pilih apakah dokumen <strong>Diurus Perusahaan</strong> (dibuatkan travel, include paket) atau <strong>Sudah Punya</strong> (cukup minta berkas). Centang jika berkas sudah diterima/selesai.</p>
            </div>
        </div>

        <div class="space-y-2.5">
            @foreach ($documentItems as $docItem)
                @php
                    $defaultOwn = in_array($docItem->code, ['DOC-VISA'], true) ? 'company' : 'self';
                    $defaultChecked = in_array($docItem->id, old('submitted_docs', []));
                @endphp
                <div class="p-3.5 rounded-xl border transition space-y-2"
                     x-data="{
                        own: @js(old('doc_ownership.' . $docItem->id, $defaultOwn)),
                        checked: {{ $defaultChecked ? 'true' : 'false' }},
                        hasFile: false,
                        fileName: '',
                        previewUrl: '',
                        isPdf: false,
                        printedName: @js(old('doc_printed_name.' . $docItem->id, '')),
                        get done() { return this.checked || this.hasFile; },
                        get nameMismatch() {
                            const a = (this.printedName || '').trim().replace(/\s+/g, ' ').toUpperCase();
                            const b = (full_name || '').trim().replace(/\s+/g, ' ').toUpperCase();
                            return a !== '' && b !== '' && a !== b;
                        },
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
                            this.hasFile = true;
                            this.checked = true;
                        },
                        clearDocFile() {
                            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                            this.previewUrl = '';
                            this.fileName = '';
                            this.isPdf = false;
                            this.hasFile = false;
                            if (this.$refs.docInput) this.$refs.docInput.value = '';
                        }
                     }"
                     :class="nameMismatch ? 'border-amber-400 bg-amber-50/40' : (done ? 'border-emerald-200 bg-emerald-50/30' : (own === 'company' ? 'border-sky-200 bg-sky-50/30' : 'border-amber-200 bg-amber-50/20'))">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="space-y-2 flex-1 min-w-0">
                            <label class="flex items-center gap-2 text-sm font-semibold text-slate-800 cursor-pointer">
                                <input type="checkbox" name="submitted_docs[]" value="{{ $docItem->id }}"
                                       x-model="checked"
                                       class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>{{ $docItem->name }}</span>
                                <span class="text-[10px] font-mono text-slate-400">({{ $docItem->code }})</span>
                            </label>

                            <div class="flex flex-wrap items-center gap-2">
                                <input type="file" name="doc_files[{{ $docItem->id }}]" x-ref="docInput" class="hidden">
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
                                <input type="text" name="doc_printed_name[{{ $docItem->id }}]" x-model="printedName"
                                       placeholder="Nama di dokumen ini (opsional, cek ejaan)"
                                       class="flex-1 min-w-[180px] px-2.5 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                            </div>

                            {{-- Preview Foto / PDF Terpilih --}}
                            <div x-show="hasFile" x-cloak class="flex items-center gap-2.5 p-2 rounded-xl bg-white border border-emerald-200">
                                <template x-if="!isPdf && previewUrl">
                                    <img :src="previewUrl" alt="Preview Dokumen" class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0">
                                </template>
                                <template x-if="isPdf">
                                    <div class="w-12 h-12 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 flex items-center justify-center text-[10px] font-bold shrink-0">PDF</div>
                                </template>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-semibold text-slate-800 truncate" x-text="fileName"></div>
                                    <div class="text-[11px] text-emerald-700">Siap diunggah sebagai arsip digital</div>
                                </div>
                                <button type="button" @click="clearDocFile()" title="Hapus file"
                                        class="w-7 h-7 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 inline-flex items-center justify-center shrink-0">
                                    <x-icon name="x" class="w-4 h-4" />
                                </button>
                            </div>

                            {{-- Peringatan Soft-Required jika dicentang selesai tapi foto belum diunggah --}}
                            <div x-show="checked && !hasFile" x-cloak class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-[11px] text-amber-800 flex items-start gap-1.5">
                                <x-icon name="info" class="w-3.5 h-3.5 shrink-0 mt-0.5" />
                                <span>Foto/scan berkas belum dilampirkan — sangat disarankan unggah foto via tombol Kamera/Galeri di atas (tetap bisa disimpan).</span>
                            </div>

                            <div x-show="nameMismatch" x-cloak class="p-2 rounded-lg bg-amber-100/80 border border-amber-300 text-[11px] text-amber-900 flex items-start gap-1.5">
                                <x-icon name="alert-triangle" class="w-3.5 h-3.5 shrink-0 mt-0.5" />
                                <span><strong>Peringatan Beda Ejaan:</strong> Tertulis <strong x-text="printedName"></strong>, sedangkan di KTP <strong x-text="full_name"></strong>. Proses tetap bisa dilanjutkan.</span>
                            </div>
                        </div>
                        <select name="doc_ownership[{{ $docItem->id }}]" x-model="own"
                                class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white shrink-0">
                            <option value="self">Sudah Punya (Minta Berkas)</option>
                            <option value="company">Diurus Perusahaan (Include Paket)</option>
                        </select>
                    </div>

                    {{-- Instruksi Dinamis untuk Admin --}}
                    <div class="pt-1 border-t border-slate-200/60 flex items-center gap-1.5 text-[11px] font-semibold">
                        <template x-if="!done && own === 'self'">
                            <span class="inline-flex items-center gap-1.5 text-amber-700">
                                <x-icon name="alert-triangle" class="w-3.5 h-3.5 shrink-0" />
                                <span>Instruksi: Minta dokumen ini ke jemaah (berkas belum diterima).</span>
                            </span>
                        </template>
                        <template x-if="!done && own === 'company'">
                            <span class="inline-flex items-center gap-1.5 text-sky-700">
                                <x-icon name="info" class="w-3.5 h-3.5 shrink-0" />
                                <span>Instruksi: Segera proses / buatkan dokumen ini untuk jemaah (include paket).</span>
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
                                <span>Selesai: Dokumen telah selesai diurus oleh perusahaan.</span>
                            </span>
                        </template>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    </div> {{-- /STEP 3-5 wrapper --}}

    </div> {{-- /KOLOM KIRI --}}

    {{-- KOLOM KANAN: Sticky Ringkasan Transaksi (Checkout Panel) --}}
    <div class="xl:col-span-1 xl:sticky xl:top-20 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="font-bold text-slate-900 text-base">Ringkasan Transaksi</h2>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700"
                      x-text="gender === 'P' ? 'Perempuan' : 'Laki-laki'"></span>
            </div>

            {{-- Info Paket --}}
            <div class="space-y-1 text-xs">
                <div class="text-slate-400 uppercase font-semibold text-[10px]">Mode Registrasi</div>
                <template x-if="registrationMode === 'package'">
                    <div>
                        <div class="font-bold text-slate-900 text-sm" x-text="selectedPackage ? selectedPackage.name : '-'"></div>
                        <div class="text-slate-500" x-show="selectedPackage" x-text="'Berangkat ' + (selectedPackage?.departure_date || '-') + ' • Kamar ' + (selectedPackage?.default_room_type || '').toUpperCase()"></div>
                    </div>
                </template>
                <template x-if="registrationMode === 'savings_only'">
                    <div class="font-bold text-indigo-700 text-sm">Belum Pilih Paket (Tabungan Umroh)</div>
                </template>
            </div>

            {{-- Info Jemaah --}}
            <div class="space-y-1 text-xs pt-3 border-t border-slate-100">
                <div class="text-slate-400 uppercase font-semibold text-[10px]">Jemaah</div>
                <div class="font-bold text-slate-900 text-sm" x-text="full_name || 'Belum diisi'"></div>
                <div class="font-mono text-slate-500" x-text="nik ? ('NIK: ' + nik) : 'NIK belum diisi'"></div>
                <div x-show="activePassportInfo" x-cloak class="font-mono text-emerald-700 font-semibold" x-text="'Paspor: ' + activePassportInfo"></div>
            </div>

            {{-- Info Perlengkapan & Upgrade --}}
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <span>Perlengkapan Paket</span>
                <strong class="text-slate-900" x-text="applicableEquipments.length + ' item'"></strong>
            </div>
            <div class="flex items-center justify-between text-xs text-slate-600" x-show="selectedAddons.length > 0" x-cloak>
                <span>Layanan Upgradable</span>
                <strong class="text-indigo-700" x-text="selectedAddons.length + ' dipilih'"></strong>
            </div>

            {{-- Pakai Saldo Tabungan Jemaah (otomatis muncul jika jemaah punya tabungan & sedang pilih paket) --}}
            <div x-show="registrationMode === 'package' && savingsBalance > 0" x-cloak
                 class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-emerald-900">Saldo Tabungan Jemaah</span>
                    <span class="font-mono font-bold text-emerald-700" x-text="formatRp(savingsBalance)"></span>
                </div>
                <label class="flex items-center gap-2 text-emerald-800 cursor-pointer">
                    <input type="checkbox" x-model="useSavings"
                           @change="useSavingsStr = useSavings ? window.formatRupiahInput(Math.min(savingsBalance, totalPrice)) : '0'"
                           class="w-4 h-4 rounded border-emerald-300 text-emerald-600">
                    <span>Gunakan saldo tabungan untuk bayar paket ini</span>
                </label>
                <div x-show="useSavings" x-cloak>
                    <input type="text" name="use_savings_amount" x-model="useSavingsStr"
                           @input="useSavingsStr = window.formatRupiahInput($event.target.value)"
                           class="w-full px-3 py-1.5 rounded-lg border border-emerald-300 text-xs font-mono font-bold bg-white">
                </div>
            </div>

            {{-- Rincian Harga Live --}}
            <div x-show="registrationMode === 'package'" class="p-4 rounded-xl bg-slate-900 text-white space-y-2 text-xs">
                <div class="flex justify-between text-slate-300">
                    <span>Harga Dasar Paket</span>
                    <span class="font-mono" x-text="formatRp(basePrice)"></span>
                </div>
                <div class="flex justify-between text-indigo-300" x-show="addonPrice > 0" x-cloak>
                    <span>Tambahan Upgrade</span>
                    <span class="font-mono" x-text="'+ ' + formatRp(addonPrice)"></span>
                </div>
                <div class="flex justify-between text-rose-300" x-show="discountVal > 0" x-cloak>
                    <span>Diskon Owner</span>
                    <span class="font-mono" x-text="'- ' + formatRp(discountVal)"></span>
                </div>
                <div class="pt-2.5 border-t border-slate-700 flex justify-between items-center">
                    <span class="font-bold text-sm">Total Tagihan</span>
                    <span class="font-mono font-bold text-emerald-400 text-lg" x-text="formatRp(totalPrice)"></span>
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <button type="submit" :disabled="registrationMode === 'package' && {{ $packages->isEmpty() ? 'true' : 'false' }}"
                        class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 disabled:opacity-50 shadow-sm transition"
                        x-text="registrationMode === 'savings_only' ? 'Simpan Registrasi & Lanjut ke Kwitansi' : 'Simpan Registrasi Jemaah'">
                </button>
                <a href="{{ route('registrations.index') }}"
                   class="block w-full text-center py-2.5 px-4 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>
@endsection
