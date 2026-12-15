@extends('layouts.app')

@section('title', 'Pengaturan Aplikasi')
@section('page_title', 'Pengaturan & User Admin')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Profil Travel --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div>
            <h2 class="font-bold text-slate-900">Identitas Perusahaan &amp; Kop Surat Resmi</h2>
            <p class="text-xs text-slate-500">Digunakan otomatis pada seluruh dokumen cetak (Rekom Paspor Kemenag/Kanim, Pernyataan &amp; Jaminan, Surat Kuasa, Formulir Pendaftaran, Kwitansi, dan Manifest).</p>
        </div>

        <form method="POST" action="{{ route('settings.travel.update') }}" enctype="multipart/form-data" class="space-y-3.5"
              x-data="{
                logoPreview: @js(! empty($settings['travel_logo_path']) ? asset('storage/' . $settings['travel_logo_path']) : ''),
                logoPicked: false,
                async convertToJpgInput(event, maxW = 800) {
                    const raw = event.target.files[0];
                    if (!raw) return;
                    try {
                        const jpg = await window.compressImage(raw, maxW, 0.92);
                        const dt = new DataTransfer();
                        dt.items.add(jpg);
                        event.target.files = dt.files;
                        return jpg;
                    } catch (e) {
                        return raw;
                    }
                }
              }">
            @csrf
            <div class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <template x-if="logoPreview">
                    <img :src="logoPreview" alt="Logo" class="w-14 h-14 rounded-xl object-contain bg-white border border-slate-200 p-1 shrink-0">
                </template>
                <div x-show="!logoPreview" class="w-14 h-14 rounded-xl bg-emerald-600 text-white font-bold text-xl flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($settings['travel_name'], 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0 space-y-1">
                    <label class="block text-xs font-semibold text-slate-700">Logo Perusahaan (untuk Kop Surat PDF)</label>
                    <input type="file" name="travel_logo" accept="image/*"
                           @change="const f = await convertToJpgInput($event, 600); if (f) { logoPreview = URL.createObjectURL(f); logoPicked = true; }"
                           class="block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700">
                    <div x-show="logoPicked" x-cloak class="text-[11px] font-semibold text-emerald-700">Logo dipilih — klik "Simpan Profil Travel" di bawah untuk menyimpan.</div>
                </div>
                <div class="shrink-0">
                    <label class="block text-[10px] font-semibold text-slate-600 mb-1">Warna Kop</label>
                    <input type="color" name="travel_brand_color" value="{{ old('travel_brand_color', $settings['travel_brand_color'] ?: '#065f46') }}"
                           class="w-10 h-9 rounded-lg border border-slate-300 cursor-pointer p-0.5 bg-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="space-y-1">
                    <label class="block text-[11px] font-semibold text-slate-700">Gambar Header Kop Custom <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="file" name="travel_header_image" accept="image/*" @change="await convertToJpgInput($event, 1600)" class="block w-full text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-slate-200 file:text-slate-700">
                    @if (! empty($settings['travel_header_image_path']))
                        <div class="text-[10px] text-emerald-700 font-semibold">Header custom aktif</div>
                    @endif
                </div>
                <div class="space-y-1">
                    <label class="block text-[11px] font-semibold text-slate-700">Gambar Footer Kop Custom <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="file" name="travel_footer_image" accept="image/*" @change="await convertToJpgInput($event, 1600)" class="block w-full text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-slate-200 file:text-slate-700">
                    @if (! empty($settings['travel_footer_image_path']))
                        <div class="text-[10px] text-emerald-700 font-semibold">Footer custom aktif</div>
                    @endif
                </div>
                <p class="sm:col-span-2 text-[10px] text-slate-500">Jika dikosongkan, sistem otomatis membuatkan <strong>Kop Surat Geometris Berlapis</strong> mengikuti Logo &amp; Warna Kop Anda.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Travel *</label>
                <input type="text" name="travel_name" value="{{ old('travel_name', $settings['travel_name']) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tagline / Sub-Judul Kop <span class="font-normal text-slate-400">(opsional)</span></label>
                <input type="text" name="travel_tagline" value="{{ old('travel_tagline', $settings['travel_tagline']) }}" placeholder="Penyelenggara Perjalanan Ibadah Umrah & Haji Khusus" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Perusahaan</label>
                <textarea name="travel_address" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">{{ old('travel_address', $settings['travel_address']) }}</textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP / Telepon Perusahaan</label>
                    <input type="text" name="travel_phone" value="{{ old('travel_phone', $settings['travel_phone']) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Perusahaan</label>
                    <input type="email" name="travel_email" value="{{ old('travel_email', $settings['travel_email']) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SK Izin PPIU <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="travel_ppiu" value="{{ old('travel_ppiu', $settings['travel_ppiu']) }}" placeholder="Contoh: 02740102205290003" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Website <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="travel_website" value="{{ old('travel_website', $settings['travel_website']) }}" placeholder="www.travelanda.id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Media Sosial <span class="font-normal text-slate-400">(opsional — tampil di footer kop surat)</span></label>
                    <input type="text" name="travel_social" value="{{ old('travel_social', $settings['travel_social']) }}" placeholder="Contoh: IG @travelanda • FB Travel Anda" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-3">
                <div class="text-xs font-bold text-slate-700 uppercase tracking-wide">Penandatangan Surat &amp; Default Kemenag</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kota Kantor (Tgl Surat)</label>
                        <input type="text" name="travel_city" value="{{ old('travel_city', $settings['travel_city']) }}" placeholder="Contoh: Jakarta / Bandung" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tujuan Kemenag Default</label>
                        <input type="text" name="travel_kemenag_office" value="{{ old('travel_kemenag_office', $settings['travel_kemenag_office']) }}" placeholder="Contoh: Kabupaten / Kota ..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Penandatangan (Direktur)</label>
                        <input type="text" name="travel_director_name" value="{{ old('travel_director_name', $settings['travel_director_name']) }}" placeholder="Nama lengkap penandatangan" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan</label>
                        <input type="text" name="travel_director_title" value="{{ old('travel_director_title', $settings['travel_director_title']) }}" placeholder="Direktur Utama" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-3">
                <div>
                    <div class="text-xs font-bold text-slate-700 uppercase tracking-wide">Default Penerima Kuasa Pengambilan Paspor</div>
                    <p class="text-[11px] text-slate-500">Opsional &amp; fleksibel — tetap bisa diubah langsung saat mencetak Surat Kuasa.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Penerima Kuasa</label>
                        <input type="text" name="proxy_receiver_name" value="{{ old('proxy_receiver_name', $settings['proxy_receiver_name']) }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIK Penerima Kuasa</label>
                        <input type="text" name="proxy_receiver_nik" value="{{ old('proxy_receiver_nik', $settings['proxy_receiver_nik']) }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat, Tgl Lahir</label>
                        <input type="text" name="proxy_receiver_birth" value="{{ old('proxy_receiver_birth', $settings['proxy_receiver_birth']) }}" placeholder="Contoh: Bandung, 07-04-1990" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Penerima Kuasa</label>
                        <input type="text" name="proxy_receiver_address" value="{{ old('proxy_receiver_address', $settings['proxy_receiver_address']) }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-3">
                <div>
                    <div class="text-xs font-bold text-slate-700 uppercase tracking-wide">Penomoran Surat Rekom Paspor Otomatis</div>
                    <p class="text-[11px] text-slate-500">Isi <strong>Nomor Urut Terakhir</strong> agar sistem otomatis melanjutkan nomor surat berikutnya. Variabel tersedia: <code class="font-mono">{CABANG}</code>, <code class="font-mono">{KODE}</code>, <code class="font-mono">{NO}</code>, <code class="font-mono">{NO3}</code>, <code class="font-mono">{ROMAWI}</code>, <code class="font-mono">{BULAN}</code>, <code class="font-mono">{TAHUN}</code>.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Urut Terakhir</label>
                        <input type="number" name="letter_last_seq" min="0" value="{{ old('letter_last_seq', $settings['letter_last_seq']) }}"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-mono font-bold">
                        <div class="text-[10px] text-emerald-700 mt-0.5">Surat berikutnya: <strong>{{ (int) $settings['letter_last_seq'] + 1 }}</strong></div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Cabang ({CABANG})</label>
                        <input type="text" name="letter_branch_code" value="{{ old('letter_branch_code', $settings['letter_branch_code']) }}" placeholder="PUSAT"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Travel ({KODE})</label>
                        <input type="text" name="letter_company_code" value="{{ old('letter_company_code', $settings['letter_company_code']) }}" placeholder="TRV"
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-mono uppercase">
                    </div>
                </div>
                <div class="space-y-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Format Surat Kemenag</label>
                        <input type="text" name="letter_format_kemenag" value="{{ old('letter_format_kemenag', $settings['letter_format_kemenag']) }}"
                               class="w-full px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Format Surat Kanim (Imigrasi)</label>
                        <input type="text" name="letter_format_kanim" value="{{ old('letter_format_kanim', $settings['letter_format_kanim']) }}"
                               class="w-full px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Format Surat Pernyataan &amp; Jaminan (SPJJ)</label>
                        <input type="text" name="letter_format_spjj" value="{{ old('letter_format_spjj', $settings['letter_format_spjj']) }}"
                               class="w-full px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-mono">
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-2.5"
                 x-data="{ aiOcrEnabled: {{ $settings['ai_ocr_enabled'] === '1' ? 'true' : 'false' }}, showKey: false }">
                <div>
                    <div class="text-xs font-bold text-slate-700 uppercase tracking-wide">OCR AI Pintar (Google AI Studio / Gemini)</div>
                    <p class="text-[11px] text-slate-500">Meningkatkan akurasi baca KTP &amp; Paspor hingga ~99%. Dibatasi otomatis <strong>maksimal 100 scan / hari</strong> agar aman di kuota gratis.</p>
                </div>

                <label class="flex items-center justify-between gap-3 p-3 rounded-xl border cursor-pointer transition"
                       :class="aiOcrEnabled ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-200 bg-slate-50'">
                    <div>
                        <div class="text-xs font-bold text-slate-800">Aktifkan AI saat Scan KTP &amp; Paspor</div>
                        <div class="text-[11px] text-slate-500">Terpakai hari ini: <strong class="font-mono text-emerald-700">{{ $settings['ai_ocr_usage_today'] }} / 100</strong> scan</div>
                    </div>
                    <input type="checkbox" name="ai_ocr_enabled" value="1" x-model="aiOcrEnabled"
                           class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                </label>

                <div x-show="aiOcrEnabled" x-cloak class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700">Gemini API Key (dari aistudio.google.com)</label>
                    <div class="flex gap-2">
                        <input :type="showKey ? 'text' : 'password'" name="gemini_api_key"
                               value="{{ old('gemini_api_key', $settings['gemini_api_key']) }}"
                               placeholder="AIzaSy..."
                               class="flex-1 px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono bg-white">
                        <button type="button" @click="showKey = !showKey" title="Tampilkan / Sembunyikan Key"
                                class="w-9 h-9 rounded-xl border border-slate-300 bg-white text-slate-600 inline-flex items-center justify-center hover:bg-slate-100 shrink-0">
                            <x-icon name="eye" class="w-4 h-4" />
                        </button>
                    </div>
                    <p class="text-[10px] text-slate-500">Jika kuota harian (100/hari) habis atau koneksi terganggu, sistem otomatis kembali ke OCR lokal browser.</p>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-2">
                <div>
                    <div class="text-xs font-bold text-slate-700 uppercase tracking-wide">Template Master .XLSM SISKOPATUH (Kemenhaj)</div>
                    <p class="text-[11px] text-slate-500">Upload 1 kali file template <strong>.xlsm</strong> kosong resmi dari portal SISKOPATUH Kemenhaj. Saat export, sistem otomatis mengisi data jemaah tanpa merusak makro VBA bawaan Kemenhaj.</p>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <input type="file" name="siskopatuh_template" accept=".xlsm,.xlsx"
                           class="block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                    @if (! empty($settings['siskopatuh_template_path']))
                        <div class="text-[11px] text-emerald-700 font-semibold inline-flex items-center gap-1">
                            <x-icon name="check" class="w-3.5 h-3.5" />
                            <span>Template aktif: {{ basename($settings['siskopatuh_template_path']) }}</span>
                        </div>
                    @else
                        <div class="text-[11px] text-slate-400">Belum ada template .xlsm yang diunggah.</div>
                    @endif
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Prefix Reg</label>
                    <input type="text" name="registration_prefix" value="{{ old('registration_prefix', $settings['registration_prefix']) }}" required class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Prefix Kwitansi</label>
                    <input type="text" name="receipt_prefix" value="{{ old('receipt_prefix', $settings['receipt_prefix']) }}" required class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Prefix Serah</label>
                    <input type="text" name="handover_prefix" value="{{ old('handover_prefix', $settings['handover_prefix']) }}" required class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Prefix Biaya</label>
                    <input type="text" name="expense_prefix" value="{{ old('expense_prefix', $settings['expense_prefix']) }}" required class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase">
                </div>
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                Simpan Profil Travel
            </button>
        </form>
    </div>

    {{-- Manajemen User Admin --}}
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
            <h2 class="font-bold text-slate-900">Tambah User Admin Baru</h2>
            <form method="POST" action="{{ route('settings.users.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="name" required placeholder="Nama Lengkap" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    <input type="email" name="email" required placeholder="Email Login" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div class="flex gap-2">
                    <input type="password" name="password" required minlength="6" placeholder="Password (min. 6 karakter)" class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shrink-0">+ Tambah</button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2.5 shadow-xs">
            <h2 class="font-bold text-slate-900 text-sm">Daftar Pengguna</h2>
            @foreach ($users as $u)
                <div class="p-3 rounded-xl border border-slate-100 bg-slate-50 flex items-center justify-between gap-2">
                    <div>
                        <div class="font-semibold text-sm text-slate-900">{{ $u->name }}</div>
                        <div class="text-xs text-slate-500">{{ $u->email }} • <span class="uppercase font-semibold">{{ $u->role }}</span></div>
                    </div>
                    @if ($u->id !== auth()->id())
                        <form method="POST" action="{{ route('settings.users.toggle', $u) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $u->is_active ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    @else
                        <span class="text-xs text-emerald-700 font-semibold">Sedang Login</span>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Master Daftar Kantor Imigrasi (Kanim) untuk Surat Rekomendasi Paspor --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
            <div>
                <h2 class="font-bold text-slate-900">Daftar Kantor Imigrasi (Tujuan Rekom Paspor)</h2>
                <p class="text-xs text-slate-500">Digunakan sebagai pilihan tujuan pada <strong>Surat Rekomendasi Pembuatan Paspor</strong>. Anda dapat mengisi alamat, mengubah, atau menambah kantor baru.</p>
            </div>

            <form method="POST" action="{{ route('settings.immigration.store') }}" class="space-y-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                @csrf
                <input type="text" name="name" required placeholder="Nama Kantor Imigrasi (misal: Kepala Kantor Imigrasi Kelas I ...)"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                <div class="flex gap-2">
                    <input type="text" name="address" placeholder="Alamat kantor (opsional)"
                           class="flex-1 px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <button type="submit" title="Tambah Kantor Imigrasi"
                            class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                        <x-icon name="plus" class="w-4 h-4" />
                    </button>
                </div>
            </form>

            <div class="space-y-2.5">
                @foreach ($immigrationOffices as $office)
                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                        <form method="POST" action="{{ route('settings.immigration.update', $office) }}" class="space-y-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $office->name }}" required
                                   class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold bg-white">
                            <div class="flex gap-2">
                                <input type="text" name="address" value="{{ $office->address }}" placeholder="Alamat belum diisi (opsional)..."
                                       class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                                <button type="submit" title="Simpan Perubahan"
                                        class="w-8 h-8 rounded-lg bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                                    <x-icon name="check" class="w-4 h-4" />
                                </button>
                            </div>
                        </form>
                        <div class="flex justify-end">
                            <form method="POST" action="{{ route('settings.immigration.destroy', $office) }}" onsubmit="return confirm('Hapus Kantor Imigrasi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus Kantor Imigrasi"
                                        class="text-[11px] text-rose-600 hover:underline inline-flex items-center gap-1">
                                    <x-icon name="trash" class="w-3.5 h-3.5" /> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

    {{-- Pembaruan Sistem HaramainOS (Aplikasi & Struktur Database Otomatis) --}}
    <div class="mt-6 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs"
         x-data="{
            status: @js($updateStatus),
            checking: false,
            updating: false,
            hasUpdate: {{ ($updateStatus['pending_migrations_count'] ?? 0) > 0 ? 'true' : 'false' }},
            behindCount: 0,
            changelog: [],
            steps: [],
            feedback: '',
            feedbackOk: true,

            async checkUpdate() {
                this.checking = true;
                this.feedback = '';
                this.steps = [];
                try {
                    const res = await fetch('{{ route('settings.system-update.check') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        }
                    });
                    const data = await res.json();
                    this.feedbackOk = !!data.ok;
                    this.feedback = data.message || 'Pemeriksaan selesai.';
                    this.hasUpdate = !!data.has_update;
                    this.behindCount = Number(data.behind_count || 0);
                    this.changelog = Array.isArray(data.changelog) ? data.changelog : [];
                    if (data.status) this.status = data.status;
                } catch (e) {
                    this.feedbackOk = false;
                    this.feedback = 'Gagal menghubungi server pembaruan. Coba beberapa saat lagi.';
                } finally {
                    this.checking = false;
                }
            },

            async applyUpdate() {
                if (!confirm('Jalankan pembaruan sistem HaramainOS sekarang? Sistem akan mengunduh versi terbaru dan menyesuaikan struktur database secara otomatis tanpa menghapus data Anda.')) {
                    return;
                }
                this.updating = true;
                this.feedback = '';
                this.steps = [];
                try {
                    const res = await fetch('{{ route('settings.system-update.apply') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        }
                    });
                    const data = await res.json();
                    this.feedbackOk = !!data.ok;
                    this.feedback = data.message || 'Pembaruan selesai.';
                    this.steps = Array.isArray(data.steps) ? data.steps : [];
                    if (data.status) this.status = data.status;
                    if (data.ok) {
                        this.hasUpdate = false;
                        this.behindCount = 0;
                        this.changelog = [];
                    }
                } catch (e) {
                    this.feedbackOk = false;
                    this.feedback = 'Terjadi gangguan jaringan saat menjalankan pembaruan.';
                } finally {
                    this.updating = false;
                }
            }
         }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-slate-900 text-base flex items-center gap-2">
                    <x-icon name="refresh" class="w-5 h-5 text-emerald-600" />
                    <span>Pembaruan Sistem HaramainOS</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Periksa dan terapkan pembaruan fitur terbaru sekaligus penyesuaian struktur database secara otomatis tanpa menghapus data operasional.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <button type="button" @click="checkUpdate()" :disabled="checking || updating"
                        class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 disabled:opacity-50 inline-flex items-center gap-2 cursor-pointer">
                    <x-icon name="refresh" class="w-4 h-4" ::class="checking ? 'animate-spin' : ''" />
                    <span x-text="checking ? 'Memeriksa...' : 'Periksa Pembaruan'"></span>
                </button>
                <button type="button" @click="applyUpdate()" :disabled="checking || updating"
                        class="px-4 py-2 rounded-xl text-white text-xs font-semibold disabled:opacity-50 inline-flex items-center gap-2 cursor-pointer transition shadow-xs"
                        :class="hasUpdate ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-800 hover:bg-slate-900'">
                    <x-icon name="download" class="w-4 h-4" />
                    <span x-text="updating ? 'Memperbarui Sistem...' : 'Perbarui Aplikasi & Database'"></span>
                </button>
            </div>
        </div>

        {{-- Info Versi, Status Database & Riwayat Update --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-[11px] font-semibold uppercase text-slate-400">Versi Aplikasi</div>
                <div class="mt-1 font-bold text-slate-900 font-mono text-sm" x-text="'v' + status.version + ' (' + status.build_code + ')'"></div>
                <div class="text-[11px] text-slate-500 mt-0.5" x-text="'Build: ' + (status.build_date || '-')"></div>
            </div>
            <div class="p-3.5 rounded-xl border"
                 :class="status.pending_migrations_count > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50/60 border-emerald-200'">
                <div class="text-[11px] font-semibold uppercase" :class="status.pending_migrations_count > 0 ? 'text-amber-700' : 'text-emerald-700'">Struktur Database</div>
                <div class="mt-1 font-bold text-sm"
                     :class="status.pending_migrations_count > 0 ? 'text-amber-800' : 'text-emerald-800'"
                     x-text="status.pending_migrations_count > 0 ? (status.pending_migrations_count + ' Penyesuaian Tertunda') : 'Tersinkron & Terbaru'"></div>
                <div class="text-[11px] text-slate-500 mt-0.5">Otomatis disesuaikan saat update</div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-[11px] font-semibold uppercase text-slate-400">Riwayat Pembaruan</div>
                <div class="mt-1 text-slate-700" x-text="'Terakhir dicek: ' + (status.last_checked_at || 'Belum pernah')"></div>
                <div class="text-slate-500 mt-0.5" x-text="'Terakhir diperbarui: ' + (status.last_updated_at || 'Belum pernah')"></div>
            </div>
        </div>

        {{-- Banner Status Hasil Cek / Update --}}
        <div x-show="feedback" x-cloak class="p-3.5 rounded-xl border text-xs font-medium flex items-start gap-2"
             :class="feedbackOk ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'">
            <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5" />
            <span x-text="feedback"></span>
        </div>

        {{-- Catatan Pembaruan Tersedia --}}
        <div x-show="changelog.length > 0" x-cloak class="p-4 rounded-xl bg-sky-50/60 border border-sky-200 space-y-2">
            <div class="text-xs font-bold text-sky-900">Ringkasan Pembaruan yang Tersedia:</div>
            <div class="divide-y divide-sky-200/70 text-xs">
                <template x-for="(item, idx) in changelog" :key="'chg-' + idx">
                    <div class="py-1.5 flex items-center justify-between gap-3">
                        <span class="text-slate-800" x-text="item.summary"></span>
                        <span class="font-mono text-[11px] text-slate-500 shrink-0" x-text="item.date + ' • ' + item.code"></span>
                    </div>
                </template>
            </div>
        </div>

        {{-- Hasil Langkah-Demi-Langkah Proses Pembaruan --}}
        <div x-show="steps.length > 0" x-cloak class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
            <div class="text-xs font-bold text-slate-800">Rincian Proses Pembaruan:</div>
            <div class="space-y-1.5 text-xs">
                <template x-for="(st, sIdx) in steps" :key="'step-' + sIdx">
                    <div class="flex items-start gap-2 p-2 rounded-lg bg-white border border-slate-200">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0"
                              :class="st.status === 'done' ? 'bg-emerald-100 text-emerald-800' : (st.status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600')"
                              x-text="st.status === 'done' ? 'Selesai' : (st.status === 'failed' ? 'Gagal' : 'Lewati')"></span>
                        <div>
                            <div class="font-semibold text-slate-800" x-text="st.title"></div>
                            <div class="text-slate-500" x-text="st.detail"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Zona Berbahaya: Kosongkan Data Transaksi (Pertahankan Data Default) --}}
    <div class="mt-6 bg-white rounded-2xl border-2 border-rose-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div>
            <h2 class="font-bold text-rose-700 text-base flex items-center gap-2"><x-icon name="alert-triangle" class="w-5 h-5" /> Kosongkan Data Transaksi (Reset ke Data Default)</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Gunakan fitur ini setelah selesai uji coba agar database kembali bersih sebelum dipakai operasional.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 space-y-1">
                <div class="font-bold text-rose-800">Akan DIHAPUS / DIKOSONGKAN:</div>
                <ul class="list-disc list-inside text-rose-700 space-y-0.5">
                    <li>Data Jemaah, Paspor, &amp; Transaksi Pendaftaran</li>
                    <li>Paket Umroh/Haji &amp; Checklist Dokumen</li>
                    <li>Serah Terima Perlengkapan &amp; Foto Upload</li>
                    <li>Faktur Pembelian, Supplier, &amp; Mutasi Inventori (Stok &amp; HPP direset ke 0)</li>
                    <li>Pembayaran, Biaya Paket, Jurnal Otomatis, &amp; Log Aktivitas lama</li>
                </ul>
            </div>
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-1">
                <div class="font-bold text-emerald-800">Tetap DIPERTAHANKAN (Data Default):</div>
                <ul class="list-disc list-inside text-emerald-700 space-y-0.5">
                    <li>Akun User Admin &amp; Pengaturan Profil Travel</li>
                    <li>Daftar Akun (COA) &amp; Jenis Pembayaran (Kas/Bank)</li>
                    <li>Master Jenis Biaya Paket &amp; Master Dokumen Persyaratan</li>
                    <li>Master Perlengkapan &amp; Upgrade Kamar</li>
                </ul>
            </div>
        </div>

        <form method="POST" action="{{ route('settings.reset-data') }}"
              onsubmit="return confirm('PERINGATAN: Semua data transaksi, jemaah, faktur, inventori, jurnal, dan log akan dikosongkan permanen. Lanjutkan?')"
              class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3 pt-1">
            @csrf
            <div class="flex-1 max-w-xs">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ketik <span class="font-mono text-rose-700">RESET</span> untuk konfirmasi:</label>
                <input type="text" name="confirm_text" required placeholder="Ketik RESET"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-rose-300 text-sm font-mono uppercase focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none">
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition shadow-xs inline-flex items-center justify-center gap-2">
                <x-icon name="trash" class="w-4 h-4" />
                <span>Kosongkan Data Sekarang</span>
            </button>
        </form>
    </div>
@endsection

