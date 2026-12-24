@extends('layouts.app')

@section('title', 'Pengaturan Aplikasi')
@section('page_title', 'Pengaturan')

@section('content')
<div class="space-y-5 max-w-5xl mx-auto" x-data="{ tab: 'profil' }">
    {{-- Header Ringkas & Navigasi Tab (Scrollable horizontal di smartphone portrait) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                    <x-icon name="settings" class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <h1 class="font-bold text-slate-900 text-base sm:text-lg truncate">Pengaturan Travel &amp; Sistem</h1>
                    <p class="text-xs text-slate-500">Atur identitas perusahaan, kop surat resmi, penomoran, kantor imigrasi, dan integrasi OCR AI.</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 -mx-1 px-1">
            <button type="button" @click="tab = 'profil'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                    :class="tab === 'profil' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'">
                <x-icon name="id-card" class="w-3.5 h-3.5 shrink-0" />
                <span>Profil &amp; Kop Surat</span>
            </button>
            <button type="button" @click="tab = 'surat'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                    :class="tab === 'surat' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'">
                <x-icon name="file-text" class="w-3.5 h-3.5 shrink-0" />
                <span>Surat &amp; Imigrasi</span>
            </button>
            <button type="button" @click="tab = 'integrasi'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                    :class="tab === 'integrasi' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'">
                <x-icon name="clipboard-list" class="w-3.5 h-3.5 shrink-0" />
                <span>OCR AI &amp; Template</span>
            </button>
            <button type="button" @click="tab = 'reset'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                    :class="tab === 'reset' ? 'bg-rose-600 text-white shadow-xs' : 'bg-rose-50 text-rose-700 hover:bg-rose-100'">
                <x-icon name="alert-triangle" class="w-3.5 h-3.5 shrink-0" />
                <span>Reset Data</span>
            </button>
        </div>
    </div>

    {{-- FORM UTAMA PENGATURAN TRAVEL (Profil, Penomoran Surat, OCR AI & Template SISKOPATUH) --}}
    <form method="POST" action="{{ route('settings.travel.update') }}" enctype="multipart/form-data"
          x-show="tab !== 'reset'"
          x-data="{
            logoPreview: @js(! empty($settings['travel_logo_path']) ? asset('storage/' . $settings['travel_logo_path']) : ''),
            logoPicked: false,
            aiOcrEnabled: {{ $settings['ai_ocr_enabled'] === '1' ? 'true' : 'false' }},
            showKey: false,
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
          }"
          class="space-y-5">
        @csrf

        {{-- TAB 1: PROFIL & KOP SURAT --}}
        <div x-show="tab === 'profil'" class="space-y-5">
            {{-- Branding & Kop Surat --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4 shadow-xs">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">Logo &amp; Kop Surat Resmi</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Otomatis dipakai di halaman login, sidebar, formulir pendaftaran, kwitansi, dan surat paspor.</p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex items-center gap-3.5">
                        <template x-if="logoPreview">
                            <img :src="logoPreview" alt="Logo" class="w-14 h-14 rounded-xl object-contain bg-white border border-slate-200 p-1 shrink-0">
                        </template>
                        <div x-show="!logoPreview" class="w-14 h-14 rounded-xl bg-emerald-600 text-white font-bold text-xl flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($settings['travel_name'], 0, 1)) }}
                        </div>
                        <div class="sm:hidden">
                            <div class="text-xs font-bold text-slate-800">Logo Perusahaan</div>
                            <div class="text-[11px] text-slate-500">Format PNG/JPG/WebP</div>
                        </div>
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <label class="hidden sm:block text-xs font-semibold text-slate-700">Upload Logo Perusahaan</label>
                        <input type="file" name="travel_logo" accept="image/*"
                               @change="const f = await convertToJpgInput($event, 600); if (f) { logoPreview = URL.createObjectURL(f); logoPicked = true; }"
                               class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700">
                        <div x-show="logoPicked" x-cloak class="text-[11px] font-semibold text-emerald-700">Logo siap disimpan — klik tombol Simpan Pengaturan di bawah.</div>
                    </div>
                    <div class="flex items-center justify-between sm:flex-col sm:items-start gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-200 shrink-0">
                        <label class="text-xs sm:text-[11px] font-semibold text-slate-600">Warna Kop</label>
                        <input type="color" name="travel_brand_color" value="{{ old('travel_brand_color', $settings['travel_brand_color'] ?: '#065f46') }}"
                               class="w-12 h-9 rounded-lg border border-slate-300 cursor-pointer p-0.5 bg-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">Header Kop Custom <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="file" name="travel_header_image" accept="image/*" @change="await convertToJpgInput($event, 1600)"
                               class="block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-200 file:text-slate-700">
                        @if (! empty($settings['travel_header_image_path']))
                            <div class="text-[11px] text-emerald-700 font-semibold inline-flex items-center gap-1"><x-icon name="check" class="w-3.5 h-3.5" /> Header custom aktif</div>
                        @endif
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">Footer Kop Custom <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="file" name="travel_footer_image" accept="image/*" @change="await convertToJpgInput($event, 1600)"
                               class="block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-200 file:text-slate-700">
                        @if (! empty($settings['travel_footer_image_path']))
                            <div class="text-[11px] text-emerald-700 font-semibold inline-flex items-center gap-1"><x-icon name="check" class="w-3.5 h-3.5" /> Footer custom aktif</div>
                        @endif
                    </div>
                    <p class="sm:col-span-2 text-[11px] text-slate-500">Jika dikosongkan, HaramainOS otomatis membuatkan Kop Surat Geometris mengikuti Logo &amp; Warna Kop Anda.</p>
                </div>
            </div>

            {{-- Identitas Perusahaan --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4 shadow-xs">
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">Identitas Travel</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Travel *</label>
                        <input type="text" name="travel_name" value="{{ old('travel_name', $settings['travel_name']) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tagline / Sub-Judul Kop <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" name="travel_tagline" value="{{ old('travel_tagline', $settings['travel_tagline']) }}" placeholder="Penyelenggara Perjalanan Ibadah Umrah & Haji Khusus" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Perusahaan</label>
                        <textarea name="travel_address" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">{{ old('travel_address', $settings['travel_address']) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP / Telepon</label>
                        <input type="text" name="travel_phone" value="{{ old('travel_phone', $settings['travel_phone']) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Perusahaan</label>
                        <input type="email" name="travel_email" value="{{ old('travel_email', $settings['travel_email']) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SK Izin PPIU</label>
                        <input type="text" name="travel_ppiu" value="{{ old('travel_ppiu', $settings['travel_ppiu']) }}" placeholder="02740102205290003" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Website</label>
                        <input type="text" name="travel_website" value="{{ old('travel_website', $settings['travel_website']) }}" placeholder="www.travelanda.id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Media Sosial <span class="font-normal text-slate-400">(tampil di footer surat)</span></label>
                        <input type="text" name="travel_social" value="{{ old('travel_social', $settings['travel_social']) }}" placeholder="IG @travelanda • FB Travel Anda" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>
            </div>

            {{-- Penandatangan & Prefix Nomor --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4 shadow-xs">
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">Penandatangan Surat, Penerima Kuasa &amp; Prefix Nomor</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kota Kantor (Tgl Surat)</label>
                        <input type="text" name="travel_city" value="{{ old('travel_city', $settings['travel_city']) }}" placeholder="Majalengka / Jakarta" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tujuan Kemenag Default</label>
                        <input type="text" name="travel_kemenag_office" value="{{ old('travel_kemenag_office', $settings['travel_kemenag_office']) }}" placeholder="Kabupaten / Kota ..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Penandatangan (Direktur)</label>
                        <input type="text" name="travel_director_name" value="{{ old('travel_director_name', $settings['travel_director_name']) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan</label>
                        <input type="text" name="travel_director_title" value="{{ old('travel_director_title', $settings['travel_director_title']) }}" placeholder="Direktur Utama" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Default Penerima Kuasa Paspor</label>
                        <input type="text" name="proxy_receiver_name" value="{{ old('proxy_receiver_name', $settings['proxy_receiver_name']) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIK Penerima Kuasa</label>
                        <input type="text" name="proxy_receiver_nik" value="{{ old('proxy_receiver_nik', $settings['proxy_receiver_nik']) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">TTL Penerima Kuasa</label>
                        <input type="text" name="proxy_receiver_birth" value="{{ old('proxy_receiver_birth', $settings['proxy_receiver_birth']) }}" placeholder="Bandung, 07-04-1990" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Penerima Kuasa</label>
                        <input type="text" name="proxy_receiver_address" value="{{ old('proxy_receiver_address', $settings['proxy_receiver_address']) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <div class="text-xs font-bold text-slate-700 mb-2.5">Prefix Nomor Dokumen Transaksi</div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Registrasi</label>
                            <input type="text" name="registration_prefix" value="{{ old('registration_prefix', $settings['registration_prefix']) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kwitansi</label>
                            <input type="text" name="receipt_prefix" value="{{ old('receipt_prefix', $settings['receipt_prefix']) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Serah Terima</label>
                            <input type="text" name="handover_prefix" value="{{ old('handover_prefix', $settings['handover_prefix']) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Biaya Paket</label>
                            <input type="text" name="expense_prefix" value="{{ old('expense_prefix', $settings['expense_prefix']) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2 (Bagian 1): PENOMORAN SURAT OTOMATIS --}}
        <div x-show="tab === 'surat'" x-cloak class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4 shadow-xs">
            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">Penomoran Surat Rekom Paspor Otomatis</h2>
                <p class="text-xs text-slate-500 mt-0.5">Variabel tersedia: <code class="font-mono text-emerald-700">{CABANG}</code>, <code class="font-mono text-emerald-700">{KODE}</code>, <code class="font-mono text-emerald-700">{NO}</code>, <code class="font-mono text-emerald-700">{NO3}</code>, <code class="font-mono text-emerald-700">{ROMAWI}</code>, <code class="font-mono text-emerald-700">{BULAN}</code>, <code class="font-mono text-emerald-700">{TAHUN}</code>.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Urut Terakhir</label>
                    <input type="number" name="letter_last_seq" min="0" value="{{ old('letter_last_seq', $settings['letter_last_seq']) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono font-bold">
                    <div class="text-[11px] text-emerald-700 mt-1">Surat berikutnya: <strong>#{{ (int) $settings['letter_last_seq'] + 1 }}</strong></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Cabang ({CABANG})</label>
                    <input type="text" name="letter_branch_code" value="{{ old('letter_branch_code', $settings['letter_branch_code']) }}" placeholder="PUSAT"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Travel ({KODE})</label>
                    <input type="text" name="letter_company_code" value="{{ old('letter_company_code', $settings['letter_company_code']) }}" placeholder="TRV"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono uppercase">
                </div>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Format Surat Kemenag</label>
                    <input type="text" name="letter_format_kemenag" value="{{ old('letter_format_kemenag', $settings['letter_format_kemenag']) }}"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Format Surat Kanim (Imigrasi)</label>
                    <input type="text" name="letter_format_kanim" value="{{ old('letter_format_kanim', $settings['letter_format_kanim']) }}"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Format Surat Pernyataan &amp; Jaminan (SPJJ)</label>
                    <input type="text" name="letter_format_spjj" value="{{ old('letter_format_spjj', $settings['letter_format_spjj']) }}"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-mono">
                </div>
            </div>
        </div>

        {{-- TAB 3: INTEGRASI OCR AI & TEMPLATE SISKOPATUH --}}
        <div x-show="tab === 'integrasi'" x-cloak class="space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4 shadow-xs">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">OCR AI Pintar (Google AI Studio / Gemini)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Meningkatkan akurasi baca KTP &amp; Paspor otomatis hingga ~99% dengan batas aman <strong>100 scan / hari</strong>.</p>
                </div>

                @php $ocrPct = min(100, (int) $settings['ai_ocr_usage_today']); @endphp
                <label class="flex items-center justify-between gap-3 p-4 rounded-xl border cursor-pointer transition"
                       :class="aiOcrEnabled ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-200 bg-slate-50'">
                    <div class="space-y-1 flex-1 min-w-0">
                        <div class="text-sm font-bold text-slate-800">Aktifkan AI saat Scan KTP &amp; Paspor</div>
                        <div class="text-xs text-slate-500">Kuota terpakai hari ini: <strong class="font-mono text-emerald-700">{{ $settings['ai_ocr_usage_today'] }} / 100</strong> scan</div>
                        <div class="w-full max-w-xs h-1.5 bg-slate-200 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $ocrPct }}%"></div>
                        </div>
                    </div>
                    <input type="checkbox" name="ai_ocr_enabled" value="1" x-model="aiOcrEnabled"
                           class="w-5 h-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 shrink-0">
                </label>

                <div x-show="aiOcrEnabled" x-cloak class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Gemini API Key (dari aistudio.google.com)</label>
                    <div class="flex gap-2">
                        <input :type="showKey ? 'text' : 'password'" name="gemini_api_key"
                               value="{{ old('gemini_api_key', $settings['gemini_api_key']) }}"
                               placeholder="AIzaSy..."
                               class="flex-1 min-w-0 px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-mono bg-white">
                        <button type="button" @click="showKey = !showKey" title="Tampilkan / Sembunyikan Key"
                                class="w-10 h-10 rounded-xl border border-slate-300 bg-white text-slate-600 inline-flex items-center justify-center hover:bg-slate-100 shrink-0">
                            <x-icon name="eye" class="w-4 h-4" />
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-500">Jika kuota harian habis atau koneksi terganggu, sistem otomatis kembali ke OCR lokal browser.</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-3 shadow-xs">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">Template Master .XLSM SISKOPATUH (Kemenhaj)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Upload 1 kali file template <strong>.xlsm</strong> resmi dari portal SISKOPATUH agar export langsung mengisi data tanpa merusak makro VBA.</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <input type="file" name="siskopatuh_template" accept=".xlsm,.xlsx"
                           class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                    @if (! empty($settings['siskopatuh_template_path']))
                        <div class="text-xs text-emerald-700 font-semibold inline-flex items-center gap-1.5">
                            <x-icon name="check" class="w-4 h-4 shrink-0" />
                            <span class="break-all">Template aktif: {{ basename($settings['siskopatuh_template_path']) }}</span>
                        </div>
                    @else
                        <div class="text-xs text-slate-400">Belum ada template .xlsm yang diunggah.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Tombol Simpan Pengaturan (Full-width di smartphone portrait, rapi di kanan pada desktop) --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <span class="text-xs text-slate-500">Pastikan klik simpan setelah mengubah profil, format surat, atau pengaturan AI.</span>
            <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 inline-flex items-center justify-center gap-2 shadow-xs cursor-pointer shrink-0">
                <x-icon name="check" class="w-4 h-4" />
                <span>Simpan Pengaturan</span>
            </button>
        </div>
    </form>

    {{-- TAB 2 (Bagian 2): MASTER DAFTAR KANTOR IMIGRASI (Form terpisah agar tidak nested) --}}
    <div x-show="tab === 'surat'" x-cloak class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4 shadow-xs">
        <div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">Daftar Kantor Imigrasi (Tujuan Rekom Paspor)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Digunakan sebagai pilihan tujuan pada <strong>Surat Rekomendasi Pembuatan Paspor</strong>.</p>
        </div>

        <form method="POST" action="{{ route('settings.immigration.store') }}" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
            @csrf
            <input type="text" name="name" required placeholder="Nama Kantor Imigrasi (misal: Kepala Kantor Imigrasi Kelas I Cirebon)"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="address" placeholder="Alamat kantor (opsional)"
                       class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                <button type="submit" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Tambah Kantor</span>
                </button>
            </div>
        </form>

        <div class="space-y-2.5">
            @foreach ($immigrationOffices as $office)
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                    <form method="POST" action="{{ route('settings.immigration.update', $office) }}" class="space-y-2">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $office->name }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs font-semibold bg-white">
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" name="address" value="{{ $office->address }}" placeholder="Alamat belum diisi (opsional)..."
                                   class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white">
                            <button type="submit" class="w-full sm:w-auto px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                                <x-icon name="check" class="w-3.5 h-3.5" />
                                <span>Simpan</span>
                            </button>
                        </div>
                    </form>
                    <div class="flex justify-end">
                        <form method="POST" action="{{ route('settings.immigration.destroy', $office) }}" onsubmit="return confirm('Hapus Kantor Imigrasi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-rose-600 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                <x-icon name="trash" class="w-3.5 h-3.5" /> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- TAB 4: ZONA BERBAHAYA (RESET DATA TRANSAKSI) --}}
    <div x-show="tab === 'reset'" x-cloak class="bg-white rounded-2xl border-2 border-rose-200 p-4 sm:p-6 space-y-4 shadow-xs">
        <div>
            <h2 class="font-bold text-rose-700 text-base flex items-center gap-2">
                <x-icon name="alert-triangle" class="w-5 h-5 shrink-0" />
                <span>Kosongkan Data Transaksi (Reset ke Data Default)</span>
            </h2>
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
            <div class="flex-1 sm:max-w-xs">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ketik <span class="font-mono text-rose-700">RESET</span> untuk konfirmasi:</label>
                <input type="text" name="confirm_text" required placeholder="Ketik RESET"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-rose-300 text-sm font-mono uppercase focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none">
            </div>
            <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition shadow-xs inline-flex items-center justify-center gap-2 cursor-pointer">
                <x-icon name="trash" class="w-4 h-4" />
                <span>Kosongkan Data Sekarang</span>
            </button>
        </form>
    </div>
</div>
@endsection
