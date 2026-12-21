@extends('layouts.app')

@section('title', 'Data Jemaah')
@section('page_title', 'Data Jemaah')

@section('header_actions')
    <div class="inline-flex items-center gap-2">
        <button type="button" @click="$dispatch('open-import-historical')" title="Import Data Jemaah & Paket Lama (.xlsx)"
                class="w-10 h-10 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 transition shadow-xs shrink-0 cursor-pointer">
            <x-icon name="upload" class="w-5 h-5" />
        </button>
        <a href="{{ route('pilgrims.create') }}" title="Tambah Jemaah Baru"
           class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
            <x-icon name="user-plus" class="w-5 h-5" />
        </a>
    </div>
@endsection

@section('content')
<div class="space-y-4" x-data="{ importModalOpen: false }" @open-import-historical.window="importModalOpen = true">
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-3.5 flex flex-col sm:flex-row gap-2.5">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Cari nama jemaah, NIK, No. KK, atau No. HP..."
               class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
        <div class="flex gap-2">
            <button type="submit" title="Cari" class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                <x-icon name="search" class="w-4 h-4" />
            </button>
            @if (request('search'))
                <a href="{{ route('pilgrims.index') }}" title="Reset" class="w-10 h-10 rounded-xl border border-slate-300 text-slate-600 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                    <x-icon name="rotate-ccw" class="w-4 h-4" />
                </a>
            @endif
        </div>
    </form>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Nama Jemaah</th>
                    <th class="px-4 py-3">NIK / No. KK</th>
                    <th class="px-4 py-3">No. HP</th>
                    <th class="px-4 py-3">Paspor Aktif</th>
                    <th class="px-4 py-3 text-center">Transaksi</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($pilgrims as $p)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <a href="{{ route('pilgrims.show', $p) }}" class="font-bold text-slate-900 hover:text-emerald-700">{{ $p->full_name }}</a>
                            <div class="text-xs text-slate-400">{{ $p->gender === 'P' ? 'Perempuan' : 'Laki-laki' }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">
                            <div class="text-slate-800">{{ $p->nik }}</div>
                            @if ($p->no_kk)
                                <div class="text-slate-400">KK: {{ $p->no_kk }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->phone ?? '-' }}</td>
                        <td class="px-4 py-3">
                            @if ($p->activePassport)
                                <span class="font-mono text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">{{ $p->activePassport->passport_number }}</span>
                                @if ($p->activePassport->expiry_date)
                                    <div class="text-[11px] text-slate-400 mt-0.5">Exp: {{ $p->activePassport->expiry_date->format('d M Y') }}</div>
                                @endif
                            @else
                                <span class="text-xs text-slate-400 italic">Belum ada paspor</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            @php $trxCount = (int) $p->registrations_count + (int) $p->saving_ledgers_count; @endphp
                            <div class="inline-flex flex-col items-center gap-1">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $trxCount }}</span>
                                @if ((float) $p->savings_balance > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                                        Tabungan {{ \App\Support\Format::rupiah($p->savings_balance) }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('pilgrims.show', $p) }}" title="Detail & Riwayat Paspor"
                                   class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                                    <x-icon name="eye" class="w-4 h-4" />
                                </a>
                                <a href="{{ route('registrations.create', ['pilgrim_id' => $p->id]) }}" title="Daftarkan ke Paket"
                                   class="w-8 h-8 rounded-lg border border-slate-200 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                                    <x-icon name="plus" class="w-4 h-4" />
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada data jemaah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse ($pilgrims as $p)
            <a href="{{ route('pilgrims.show', $p) }}" class="block bg-white rounded-2xl border border-slate-200 p-4 space-y-2 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-bold text-slate-900">{{ $p->full_name }}</div>
                        <div class="font-mono text-xs text-slate-500">NIK: {{ $p->nik }}</div>
                    </div>
                    @php $trxCount = (int) $p->registrations_count + (int) $p->saving_ledgers_count; @endphp
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">{{ $trxCount }}x</span>
                        @if ((float) $p->savings_balance > 0)
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">Tabungan {{ \App\Support\Format::rupiah($p->savings_balance) }}</span>
                        @endif
                    </div>
                </div>
                <div class="text-xs text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                    <span>Paspor: <strong class="text-slate-700">{{ $p->activePassport?->passport_number ?? 'Belum ada' }}</strong></span>
                    <span>{{ $p->phone ?? '-' }}</span>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">Belum ada data jemaah.</div>
        @endforelse
    </div>

    <div>{{ $pilgrims->links() }}</div>

    {{-- Modal Import Data Historis Jemaah & Paket Lama (.xlsm SISKOPATUH / .xlsx) --}}
    <div x-show="importModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="importModalOpen = false">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden"
             x-data="{ importMode: 'siskopatuh' }"
             @click.outside="importModalOpen = false">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3 bg-slate-50/70">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Import Data Historis Jemaah &amp; Paket Lama</h3>
                    <p class="text-xs text-slate-500">Khusus arsip alumni &amp; paket yang sudah lewat (tanpa jurnal akuntansi &amp; tanpa potong stok).</p>
                </div>
                <button type="button" @click="importModalOpen = false" title="Tutup"
                        class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            <form method="POST" action="{{ route('pilgrims.import-xlsx') }}" enctype="multipart/form-data" class="p-5 space-y-4 overflow-y-auto">
                @csrf
                <input type="hidden" name="import_mode" :value="importMode">

                {{-- Pilihan Format File --}}
                <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100">
                    <button type="button" @click="importMode = 'siskopatuh'"
                            class="py-2 px-3 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="importMode === 'siskopatuh' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-800'">
                        Template SISKOPATUH (.xlsm)
                    </button>
                    <button type="button" @click="importMode = 'template'"
                            class="py-2 px-3 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="importMode === 'template' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-800'">
                        Template HaramainOS (.xlsx)
                    </button>
                </div>

                {{-- Form Info Paket (Wajib untuk Template SISKOPATUH .xlsm) --}}
                <div x-show="importMode === 'siskopatuh'" class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-3">
                    <div class="text-xs font-bold text-emerald-900">Langkah 1: Ketik Identitas Paket Lama untuk File .xlsm Ini</div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Paket *</label>
                        <input type="text" name="package_name" :required="importMode === 'siskopatuh'"
                               placeholder="Contoh: Umroh Syawal 2025 (12 Hari)"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jenis Paket</label>
                            <select name="package_type" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                                <option value="umroh">Umroh</option>
                                <option value="haji">Haji</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tgl Berangkat</label>
                            <input type="date" name="departure_date" value="{{ now()->subMonth()->format('Y-m-d') }}"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kode Paket (opsional)</label>
                            <input type="text" name="package_code" placeholder="Otomatis"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase bg-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Status Paket</label>
                            <select name="package_status" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white font-semibold">
                                <option value="completed">Selesai / Arsip Paket Lama</option>
                                <option value="open">Buka Pendaftaran (Aktif di Dashboard)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Harga Paket per Jemaah (opsional, Rp)</label>
                            <input type="text" name="package_price" data-rupiah placeholder="0"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                        </div>
                    </div>
                </div>

                {{-- Download Template HaramainOS (khusus tab Template .xlsx) --}}
                <div x-show="importMode === 'template'" x-cloak class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-emerald-900">
                        <div class="font-bold">Langkah 1: Unduh Template Excel (.xlsx)</div>
                        <div class="text-emerald-700 mt-0.5">Bisa memuat banyak paket sekaligus dalam 1 file Excel.</div>
                    </div>
                    <a href="{{ route('pilgrims.import-template') }}"
                       class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center justify-center gap-1.5 shrink-0">
                        <x-icon name="download" class="w-4 h-4" />
                        <span>Download Template .xlsx</span>
                    </a>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700"
                           x-text="importMode === 'siskopatuh' ? 'Langkah 2: Upload File Template Jamaah Umroh (.xlsm / .xlsx) *' : 'Langkah 2: Pilih File Template HaramainOS (.xlsx) *'"></label>
                    <input type="file" name="file" accept=".xlsm,.xlsx" required
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-xl p-1.5">
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 space-y-1">
                    <div class="font-bold text-slate-700">Catatan Penting:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        <li>Mendukung langsung file <strong>Template SISKOPATUH (.xlsm)</strong> (kolom A–V: Title, Nama, Ayah, NIK, Paspor, TTL, Alamat lengkap, HP, Pendidikan, Pekerjaan).</li>
                        <li>Paket otomatis dibuat berstatus <strong>Selesai (Completed)</strong> &amp; jemaah berstatus <strong>Sudah Berangkat (Lunas)</strong>.</li>
                        <li>Jemaah dengan NIK sama tidak akan diduplikasi; riwayat paspor &amp; keberangkatan otomatis terhubung.</li>
                        <li>Proses ini <strong>tidak membuat jurnal keuangan</strong> dan <strong>tidak mengurangi stok gudang</strong>.</li>
                    </ul>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="importModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1.5">
                        <x-icon name="upload" class="w-4 h-4" />
                        <span>Mulai Import Data</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

