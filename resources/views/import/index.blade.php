@extends('layouts.app')

@section('title', 'Import Data')
@section('page_title', 'Pusat Import Data')

@section('content')
<div class="space-y-5"
     x-data="{
        activeTab: @js(request('tab', 'pilgrims')),
        importMode: 'siskopatuh'
     }">

    {{-- Info Ringkas & Keamanan Data --}}
    <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-xs flex items-start gap-3">
        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 inline-flex items-center justify-center shrink-0">
            <x-icon name="upload" class="w-5 h-5" />
        </span>
        <div class="text-xs text-slate-600 space-y-0.5">
            <div class="font-bold text-slate-900 text-sm">Import Cepat Data Lama &amp; Operasional Paket</div>
            <div>Seluruh proses import di halaman ini dirancang <strong>aman (tanpa jurnal akuntansi ganda &amp; tanpa potong stok gudang)</strong>, dengan proteksi anti-duplikat berdasarkan NIK dan pencocokan nama otomatis.</div>
        </div>
    </div>

    {{-- Daftar File Tidak Cocok (jika ada dari Tab 2 atau Tab 3) --}}
    @if (session('unmatched_files'))
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-xs text-amber-900 space-y-1.5">
            <div class="font-bold flex items-center gap-1.5">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ count(session('unmatched_files')) }} file tidak otomatis tertaut (nama file beda ejaan / bukan jemaah paket ini — tidak dipaksa tempel):</span>
            </div>
            <div class="flex flex-wrap gap-1.5 pt-1">
                @foreach (session('unmatched_files') as $uf)
                    <span class="px-2 py-0.5 rounded bg-white border border-amber-300 font-mono text-[11px]">{{ $uf }}</span>
                @endforeach
            </div>
        </div>
    @endif

    @if (session('unmatched_ops'))
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-xs text-amber-900 space-y-1.5">
            <div class="font-bold flex items-center gap-1.5">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>Beberapa nama pada Excel operasional tidak ditemukan di paket ini (misal Tour Leader / beda ejaan):</span>
            </div>
            <div class="flex flex-wrap gap-1.5 pt-1">
                @foreach (session('unmatched_ops') as $uo)
                    <span class="px-2 py-0.5 rounded bg-white border border-amber-300 text-[11px]">{{ $uo }}</span>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tab Bar 4 Modul Import --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-2 shadow-xs overflow-x-auto">
        <div class="flex items-center gap-1.5 min-w-max">
            <button type="button" @click="activeTab = 'pilgrims'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'pilgrims' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="users" class="w-4 h-4 shrink-0" />
                <span>1. Jemaah &amp; Paket (.xlsm / .xlsx)</span>
            </button>
            <button type="button" @click="activeTab = 'documents'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'documents' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="image" class="w-4 h-4 shrink-0" />
                <span>2. Berkas Foto Massal</span>
            </button>
            <button type="button" @click="activeTab = 'operational'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'operational' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="plane" class="w-4 h-4 shrink-0" />
                <span>3. Operasional (DOE, Seat, Roomlist, Usia)</span>
            </button>
            <button type="button" @click="activeTab = 'stock'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer"
                    :class="activeTab === 'stock' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon name="boxes" class="w-4 h-4 shrink-0" />
                <span>4. Stok Awal Perlengkapan</span>
            </button>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: IMPORT JEMAAH & PAKET (.xlsm SISKOPATUH / .xlsx)               --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'pilgrims'" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-slate-900 text-base">Import Jemaah, Paspor &amp; Paket</h2>
                <p class="text-xs text-slate-500">Otomatis membuat paket, profil jemaah (anti-duplikat NIK), paspor, registrasi, dan 7 baris checklist dokumen.</p>
            </div>
            <div class="inline-flex p-1 rounded-xl bg-slate-100 shrink-0">
                <button type="button" @click="importMode = 'siskopatuh'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer"
                        :class="importMode === 'siskopatuh' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600'">
                    Template SISKOPATUH (.xlsm)
                </button>
                <button type="button" @click="importMode = 'template'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer"
                        :class="importMode === 'template' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600'">
                    Template HaramainOS (.xlsx)
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('pilgrims.import-xlsx') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="redirect_to" value="import">
            <input type="hidden" name="import_mode" :value="importMode">

            <div x-show="importMode === 'siskopatuh'" class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-3">
                <div class="text-xs font-bold text-emerald-900">Langkah 1: Ketik Identitas Paket untuk File .xlsm Ini</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Paket *</label>
                        <input type="text" name="package_name" :required="importMode === 'siskopatuh'"
                               placeholder="Contoh: Umroh Januari 2027 (12 Hari)"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status Paket</label>
                        <select name="package_status" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs bg-white font-semibold">
                            <option value="open">Buka Pendaftaran (Aktif di Dashboard)</option>
                            <option value="completed">Selesai / Arsip Paket Lama</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Program</label>
                        <select name="package_type" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs bg-white">
                            <option value="umroh">Umroh</option>
                            <option value="haji">Haji</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Berangkat</label>
                        <input type="date" name="departure_date" value="{{ now()->format('Y-m-d') }}"
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs bg-white">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Kode Paket</label>
                            <input type="text" name="package_code" placeholder="Otomatis"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-mono uppercase bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Harga (Rp)</label>
                            <input type="text" name="package_price" data-rupiah placeholder="0"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs bg-white">
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="importMode === 'template'" x-cloak class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-emerald-900">
                    <div class="font-bold">Template Multi-Paket HaramainOS (.xlsx)</div>
                    <div class="text-emerald-700 mt-0.5">Cocok untuk mengimpor banyak paket alumni sekaligus dalam 1 file Excel.</div>
                </div>
                <a href="{{ route('pilgrims.import-template') }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center justify-center gap-1.5 shrink-0">
                    <x-icon name="download" class="w-4 h-4" />
                    <span>Download Template .xlsx</span>
                </a>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5"
                       x-text="importMode === 'siskopatuh' ? 'Langkah 2: Upload File TEMPLATE JAMAAH UMROH (.xlsm / .xlsx) *' : 'Langkah 2: Upload File Template HaramainOS (.xlsx) *'"></label>
                <input type="file" name="file" accept=".xlsm,.xlsx" required
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-xl p-1.5">
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-2 shadow-xs cursor-pointer">
                    <x-icon name="upload" class="w-4 h-4" />
                    <span>Mulai Import Jemaah &amp; Paket</span>
                </button>
            </div>
        </form>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 2: IMPORT BERKAS FOTO MASSAL (MULTI-FILE)                         --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'documents'" x-cloak class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5 shadow-xs">
        <div>
            <h2 class="font-bold text-slate-900 text-base">Import Berkas Foto Massal (1 Folder Sekaligus)</h2>
            <p class="text-xs text-slate-500">Pilih banyak file foto sekaligus (misal semua file di folder <span class="font-mono">1.KTP</span>, <span class="font-mono">2. KK</span>, <span class="font-mono">5. PASPOR</span>, atau <span class="font-mono">6. VAKSIN</span>). Nama file otomatis dicocokkan ke nama jemaah.</p>
        </div>

        <form method="POST" action="{{ route('import.documents') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Paket Tujuan *</label>
                    <select name="package_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        <option value="">-- Pilih Paket --</option>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->registrations_count }} jemaah • {{ strtoupper($pkg->status) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Dokumen *</label>
                    <select name="doc_code" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        @foreach ($documentItems as $doc)
                            <option value="{{ $doc->code }}">{{ $doc->name }} ({{ $doc->code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Banyak File Foto / PDF Sekaligus (Ctrl+A di Folder) *</label>
                <input type="file" name="files[]" multiple accept="image/*,.pdf" required
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-300 rounded-xl p-1.5">
                <p class="text-[11px] text-slate-400 mt-1">File sistem seperti <span class="font-mono">Thumbs.db</span> otomatis diabaikan. Khusus dokumen <strong>Vaksin</strong>, status vaksin jemaah otomatis diubah menjadi <strong>Aktif</strong>.</p>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-2 shadow-xs cursor-pointer">
                    <x-icon name="upload" class="w-4 h-4" />
                    <span>Upload &amp; Tautkan Otomatis</span>
                </button>
            </div>
        </form>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 3: IMPORT OPERASIONAL PAKET (DOE, SEAT, ROOMLIST, USIA)           --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'operational'" x-cloak class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5 shadow-xs">
        <div>
            <h2 class="font-bold text-slate-900 text-base">Import Data Operasional Paket (.xlsx)</h2>
            <p class="text-xs text-slate-500">Lengkapi otomatis Tanggal Expired Paspor (DOE), Nomor Seat, Roomlist (termasuk Quint), dan Riwayat Kesehatan dari Excel operasional Anda.</p>
        </div>

        <form method="POST" action="{{ route('import.operational') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Paket Tujuan *</label>
                    <select name="package_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        <option value="">-- Pilih Paket --</option>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->registrations_count }} jemaah)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis File Excel Operasional *</label>
                    <select name="ops_type" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                        <option value="manifest_tiket">Manifest Tiket / Visa / Asuransi (Update Tgl Expired Paspor &amp; Hubungan)</option>
                        <option value="block_seat">Data Block Seat Pesawat (Update Nomor Seat &amp; Hubungan)</option>
                        <option value="roomlist">Roomlist Hotel Saudi / Jakarta (Update No. Kamar &amp; Tipe Quad/Triple/Double/Quint)</option>
                        <option value="usia">Data Usia Umroh (Update Riwayat Kesehatan &amp; Kursi Roda)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Upload File Excel Operasional (.xlsx) *</label>
                <input type="file" name="file" accept=".xlsx,.xlsm" required
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-xl p-1.5">
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-2 shadow-xs cursor-pointer">
                    <x-icon name="upload" class="w-4 h-4" />
                    <span>Import Data Operasional</span>
                </button>
            </div>
        </form>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 4: IMPORT STOK AWAL PERLENGKAPAN (.xlsx)                          --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'stock'" x-cloak class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5 shadow-xs">
        <div>
            <h2 class="font-bold text-slate-900 text-base">Import Stok Awal &amp; HPP Perlengkapan ({{ $stockedCount }} Item)</h2>
            <p class="text-xs text-slate-500">Isi saldo stok gudang awal seluruh perlengkapan sekaligus tanpa input manual satu per satu.</p>
        </div>

        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-emerald-900">
                <div class="font-bold">Langkah 1: Unduh Template Stok Awal (.xlsx)</div>
                <div class="text-emerald-700 mt-0.5">Berisi seluruh {{ $stockedCount }} item perlengkapan aktif. Ubah kolom <span class="font-mono">stok_awal_baru</span> dan <span class="font-mono">hpp_rata_rata</span>.</div>
            </div>
            <a href="{{ route('import.stock-template') }}"
               class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center justify-center gap-1.5 shrink-0">
                <x-icon name="download" class="w-4 h-4" />
                <span>Download Template Stok .xlsx</span>
            </a>
        </div>

        <form method="POST" action="{{ route('import.stock') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Langkah 2: Upload Template Stok Awal (.xlsx) *</label>
                <input type="file" name="file" accept=".xlsx" required
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-xl p-1.5">
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-2 shadow-xs cursor-pointer">
                    <x-icon name="upload" class="w-4 h-4" />
                    <span>Simpan Stok Awal</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

