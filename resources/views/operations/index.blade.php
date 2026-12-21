@extends('layouts.app')

@section('title', 'Operasional Keberangkatan')
@section('page_title', 'Operasional Keberangkatan')

@section('header_actions')
    @if ($selectedPackage)
        <div class="flex items-center gap-2" x-data="{ exportOpen: false }">
            {{-- 1 Dropdown Terpusat untuk Semua Cetak & Export --}}
            <div class="relative">
                <button type="button" @click="exportOpen = !exportOpen"
                        class="h-10 px-3.5 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 inline-flex items-center gap-2 shadow-xs shrink-0">
                    <x-icon name="printer" class="w-4 h-4 shrink-0" />
                    <span class="hidden sm:inline">Cetak &amp; Export</span>
                    <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform" ::class="exportOpen ? 'rotate-90' : ''" />
                </button>

                <div x-show="exportOpen" x-cloak @click.away="exportOpen = false" x-transition
                     class="absolute right-0 mt-2 w-64 rounded-2xl bg-white border border-slate-200 shadow-xl py-2 z-40 text-xs">
                    <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Export Excel / CSV</div>
                    <a href="{{ route('print.ops.siskopatuh.xlsm', $selectedPackage) }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 font-semibold">
                        <x-icon name="download" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>SISKOPATUH Langsung (.xlsm)</span>
                    </a>
                    <a href="{{ route('print.ops.siskopatuh.csv', $selectedPackage) }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="download" class="w-3.5 h-3.5 shrink-0 text-indigo-600" />
                        <span>Template SISKOPATUH (.csv)</span>
                    </a>
                    <a href="{{ route('print.ops.manifest.xlsx', $selectedPackage) }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 font-semibold">
                        <x-icon name="download" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>Manifest Tiket / Visa / Asuransi (.xlsx)</span>
                    </a>
                    <a href="{{ route('print.ops.airline-manifest.csv', $selectedPackage) }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="download" class="w-3.5 h-3.5 shrink-0 text-slate-500" />
                        <span>Manifest Maskapai (.csv)</span>
                    </a>
                    <a href="{{ route('print.ops.idcard.csv', $selectedPackage) }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="download" class="w-3.5 h-3.5 shrink-0 text-slate-500" />
                        <span>Data ID Card &amp; Stiker Koper</span>
                    </a>
                    <a href="{{ route('print.ops.shortage.csv', $selectedPackage) }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="download" class="w-3.5 h-3.5 shrink-0 text-slate-500" />
                        <span>Matriks Kekurangan Dokumen</span>
                    </a>

                    <div class="my-1.5 border-t border-slate-100"></div>
                    <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Cetak PDF</div>
                    <a href="{{ route('print.manifest.pdf', $selectedPackage) }}" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="printer" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>Manifest Keberangkatan</span>
                    </a>
                    <a href="{{ route('print.ops.roomlist.pdf', $selectedPackage) }}" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="printer" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>Rooming List Hotel</span>
                    </a>
                    <a href="{{ route('print.ops.blockseat.pdf', $selectedPackage) }}" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="printer" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>Block Seat Pesawat &amp; Absensi</span>
                    </a>
                    <a href="{{ route('print.ops.stickers.pdf', $selectedPackage) }}" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="printer" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>Stiker Koper (No. Kamar)</span>
                    </a>
                    <a href="{{ route('print.ops.attendance.pdf', $selectedPackage) }}" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="printer" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>Absensi Manasik / Kegiatan</span>
                    </a>
                    <a href="{{ route('print.ops.name-labels.pdf', $selectedPackage) }}" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="printer" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>Label Nama Koper &amp; Cover Paspor</span>
                    </a>
                    <a href="{{ route('print.ops.room-doors.pdf', $selectedPackage) }}" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <x-icon name="printer" class="w-3.5 h-3.5 shrink-0 text-emerald-600" />
                        <span>Penanda Pintu Kamar Hotel</span>
                    </a>
                </div>
            </div>

            <a href="{{ route('packages.edit', $selectedPackage) }}" title="Edit Info Hotel / TL / Muthawif Paket"
               class="w-10 h-10 rounded-xl border border-slate-300 text-slate-700 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                <x-icon name="settings" class="w-4 h-4" />
            </a>
        </div>
    @endif
@endsection

@section('content')
<div class="space-y-4"
     x-data="{
        docModalOpen: false,
        docEditMode: false,
        docData: {
            action: '',
            pilgrimName: '',
            docName: '',
            docCode: '',
            isDone: false,
            ownership: 'self',
            printedName: '',
            notes: '',
            fileUrl: '',
            isPdf: false,
            detailUrl: '',
            passportNumber: '',
            passportName: '',
            passportIssueDate: '',
            passportExpiryDate: '',
            passportOffice: '',
            vaccineStatus: 'belum',
            vaccineExpiryDate: '',
            vaccineDoses: ''
        },
        newFilePreview: '',
        newFileName: '',
        newFileIsPdf: false,
        openDocModal(payload) {
            this.docData = payload;
            const needsQuickFill = (payload.docCode === 'DOC-VAKSIN' && !payload.vaccineExpiryDate)
                || (payload.docCode === 'DOC-PASPOR' && !payload.passportExpiryDate);
            this.docEditMode = !payload.fileUrl || needsQuickFill;
            this.clearNewDocFile();
            this.docModalOpen = true;
        },
        async handleDocFile(event) {
            const raw = event.target.files[0];
            if (!raw) return;
            let finalFile = raw;
            this.newFileIsPdf = raw.type === 'application/pdf' || raw.name.toLowerCase().endsWith('.pdf');
            if (!this.newFileIsPdf && raw.type.startsWith('image/') && typeof window.compressImage === 'function') {
                try {
                    finalFile = await window.compressImage(raw, 1400, 0.82);
                } catch (e) {}
            }
            const dt = new DataTransfer();
            dt.items.add(finalFile);
            if (this.$refs.modalDocInput) this.$refs.modalDocInput.files = dt.files;
            event.target.value = '';
            if (this.newFilePreview) URL.revokeObjectURL(this.newFilePreview);
            this.newFilePreview = this.newFileIsPdf ? '' : URL.createObjectURL(finalFile);
            this.newFileName = finalFile.name;
            this.docData.isDone = true;
        },
        clearNewDocFile() {
            if (this.newFilePreview) URL.revokeObjectURL(this.newFilePreview);
            this.newFilePreview = '';
            this.newFileName = '';
            this.newFileIsPdf = false;
            if (this.$refs.modalDocInput) this.$refs.modalDocInput.value = '';
        }
     }">
    {{-- Pemilih Paket + Strip Ringkasan Ringkas dalam 1 Kartu --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
        <form method="GET" action="{{ route('operations.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="flex items-center gap-2 text-sm font-bold text-slate-800 shrink-0">
                <x-icon name="plane" class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>Paket:</span>
            </div>
            <select name="package_id" onchange="this.form.submit()"
                    class="flex-1 px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-semibold bg-white">
                @forelse ($packages as $pkg)
                    <option value="{{ $pkg->id }}" @selected($selectedPackage?->id === $pkg->id)>
                        {{ $pkg->code }} — {{ $pkg->name }} (Berangkat: {{ $pkg->departure_date->format('d M Y') }} • {{ $pkg->registrations_count }} Jemaah)
                    </option>
                @empty
                    <option value="">Belum ada paket tersedia</option>
                @endforelse
            </select>
        </form>

        @if ($selectedPackage)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-2.5 border-t border-slate-100 text-xs">
                <span class="text-slate-600">Jemaah: <strong class="font-mono text-slate-900">{{ $stats['total'] }}</strong></span>
                <span class="{{ $stats['passport_issue'] > 0 ? 'text-amber-700 font-semibold' : 'text-slate-600' }}">
                    Paspor &lt; 6 Bln / Kosong: <strong class="font-mono">{{ $stats['passport_issue'] }}</strong>
                </span>
                <span class="{{ $stats['vaccine_issue'] > 0 ? 'text-amber-700 font-semibold' : 'text-slate-600' }}">
                    Vaksin Belum/Exp: <strong class="font-mono">{{ $stats['vaccine_issue'] }}</strong>
                </span>
                <span class="{{ $stats['name_mismatch'] > 0 ? 'text-rose-600 font-semibold' : 'text-slate-600' }}">
                    Beda Ejaan Nama: <strong class="font-mono">{{ $stats['name_mismatch'] }}</strong>
                </span>
                <span class="text-emerald-700 font-semibold">
                    ID SISKOPATUH: <strong class="font-mono">{{ $stats['kemenhaj_ready'] }}/{{ $stats['total'] }}</strong>
                </span>
            </div>
        @endif
    </div>

    @if (! $selectedPackage)
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
            Belum ada paket keberangkatan. Buat paket terlebih dahulu di menu <strong>Paket Umroh &amp; Haji</strong>.
        </div>
    @else
        {{-- 4 Tab Bersih (Tanpa Tombol Menumpuk di Sebelahnya) --}}
        @php
            $tabs = [
                'matrix' => ['label' => 'Dokumen & Vaksin', 'icon' => 'file-check'],
                'room_seat' => ['label' => 'Kamar & Seat', 'icon' => 'briefcase'],
                'idcard' => ['label' => 'ID Kemenhaj & Koper', 'icon' => 'id-card'],
                'passport' => ['label' => 'Paspor & Surat', 'icon' => 'clipboard-list'],
            ];
        @endphp
        <div class="flex items-center gap-1.5 overflow-x-auto border-b border-slate-200 pb-2">
            @foreach ($tabs as $key => $tab)
                <a href="{{ route('operations.index', ['package_id' => $selectedPackage->id, 'tab' => $key]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ $activeTab === $key ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-white hover:text-slate-900' }}">
                    <x-icon :name="$tab['icon']" class="w-4 h-4 shrink-0" />
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endforeach
        </div>

        {{-- ================================================================
             TAB 1: MATRIKS KEKURANGAN DOKUMEN & VAKSIN
             ================================================================ --}}
        @if ($activeTab === 'matrix')
            <form method="POST" action="{{ route('operations.vaccines.save', $selectedPackage) }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                @csrf
                <div class="p-4 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-900 text-sm">Matriks Dokumen, Paspor (&lt; 6 Bln), &amp; Vaksin</h2>
                        <p class="text-xs text-slate-500">Ubah status vaksin langsung di tabel lalu klik Simpan. Klik nama jemaah untuk melengkapi dokumen.</p>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1.5 shrink-0">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Simpan</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr>
                                <th class="px-3 py-3 text-center w-10">No</th>
                                <th class="px-3 py-3 min-w-[175px]">Jemaah &amp; Usia</th>
                                <th class="px-3 py-3 text-center">L/P</th>
                                <th class="px-3 py-3 min-w-[125px]">Paspor (&ge; 6 Bln)</th>
                                <th class="px-3 py-3 min-w-[225px]">Vaksin Meningitis (Status / Exp / Dosis)</th>
                                @foreach ($docItems as $doc)
                                    <th class="px-2 py-3 text-center whitespace-nowrap" title="{{ $doc->name }}">{{ $doc->code === 'DOC-VAKSIN' ? 'MENINGITIS' : str_replace('DOC-', '', $doc->code) }}</th>
                                @endforeach
                                <th class="px-3 py-3">Warning</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($registrations as $idx => $reg)
                                @php
                                    $p = $reg->pilgrim;
                                    $pp = $reg->passport ?? $p->activePassport;
                                    $pStatus = $reg->passportValidityStatus();
                                    $vStatus = $p->effectiveVaccineStatus($selectedPackage->departure_date);
                                    $nameWarns = $reg->nameDiscrepancies();
                                    $docMap = $reg->equipments->keyBy('equipment_item_id');
                                @endphp
                                <tr>
                                    <td class="px-3 py-2.5 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-2.5">
                                        <a href="{{ route('registrations.show', $reg) }}" class="font-bold text-slate-900 hover:text-emerald-700 block">
                                            {{ $p->full_name }}
                                        </a>
                                        <div class="text-[11px] text-slate-500">
                                            {{ ! is_null($p->age) ? $p->age . ' th' : 'Usia -' }}
                                            @if ($reg->needs_wheelchair) • <span class="text-amber-700 font-semibold">Kursi Roda</span> @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-semibold">{{ $p->gender }}</td>
                                    <td class="px-3 py-2.5">
                                        @if ($pp)
                                            <div class="font-mono font-semibold text-slate-800">{{ $pp->passport_number }}</div>
                                            @if ($pStatus === 'valid')
                                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">Aman ({{ $pp->expiry_date?->format('d/m/y') }})</span>
                                            @elseif ($pStatus === 'expiring_soon')
                                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">&lt; 6 Bln ({{ $pp->expiry_date?->format('d/m/y') }})</span>
                                            @elseif ($pStatus === 'expired')
                                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-semibold">Expired ({{ $pp->expiry_date?->format('d/m/y') }})</span>
                                            @else
                                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px]">Exp kosong</span>
                                            @endif
                                        @else
                                            <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-semibold">Belum Ada</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <div class="flex flex-col gap-1">
                                            <div class="flex items-center gap-1.5">
                                                <select name="vaccines[{{ $reg->id }}][vaccine_status]" class="px-2 py-1 rounded-lg border border-slate-300 text-[11px] font-semibold bg-white">
                                                    <option value="belum" @selected($p->vaccine_status === 'belum')>Belum</option>
                                                    <option value="aktif" @selected($p->vaccine_status === 'aktif')>Aktif</option>
                                                    <option value="expired" @selected($p->vaccine_status === 'expired')>Expired</option>
                                                </select>
                                                <input type="date" name="vaccines[{{ $reg->id }}][vaccine_expiry_date]" value="{{ $p->vaccine_expiry_date?->format('Y-m-d') }}"
                                                       title="Berlaku Sampai" class="px-2 py-1 rounded-lg border border-slate-300 text-[11px] bg-white">
                                            </div>
                                            <input type="text" name="vaccines[{{ $reg->id }}][vaccine_doses]" value="{{ $p->vaccine_doses }}" placeholder="Dosis / Jenis vaksin..."
                                                   class="px-2 py-1 rounded-lg border border-slate-300 text-[11px] bg-white">
                                        </div>
                                    </td>
                                    @foreach ($docItems as $doc)
                                        @php
                                            $de = $docMap->get($doc->id);
                                            $isDocDone = ($de && $de->is_submitted)
                                                || ($doc->code === 'DOC-PASPOR' && $pp !== null)
                                                || ($doc->code === 'DOC-VAKSIN' && $vStatus === 'aktif');
                                            $docFilePath = $de?->file_path
                                                ?: ($doc->code === 'DOC-KTP' ? $p->ktp_photo_path : null)
                                                ?: ($doc->code === 'DOC-PASPOR' ? $pp?->photo_path : null);
                                            $docFileUrl = $docFilePath ? asset('storage/' . $docFilePath) : '';
                                            $docModalPayload = [
                                                'action' => route('operations.document.save', [$reg, $doc]),
                                                'pilgrimName' => $p->full_name,
                                                'docName' => $doc->name,
                                                'docCode' => $doc->code,
                                                'isDone' => $isDocDone,
                                                'ownership' => $de?->ownership ?? ($doc->code === 'DOC-VISA' ? 'company' : 'self'),
                                                'printedName' => $de?->printed_name ?? '',
                                                'notes' => $de?->notes ?? '',
                                                'fileUrl' => $docFileUrl,
                                                'isPdf' => $docFilePath ? str_ends_with(strtolower($docFilePath), '.pdf') : false,
                                                'detailUrl' => route('registrations.show', $reg),
                                                'passportNumber' => $pp?->passport_number ?? '',
                                                'passportName' => $pp?->passport_name ?? '',
                                                'passportIssueDate' => $pp?->issue_date?->format('Y-m-d') ?? '',
                                                'passportExpiryDate' => $pp?->expiry_date?->format('Y-m-d') ?? '',
                                                'passportOffice' => $pp?->issuing_office ?? '',
                                                'vaccineStatus' => $p->vaccine_status ?? 'belum',
                                                'vaccineExpiryDate' => $p->vaccine_expiry_date?->format('Y-m-d') ?? '',
                                                'vaccineDoses' => $p->vaccine_doses ?? '',
                                            ];
                                        @endphp
                                        <td class="px-2 py-2.5 text-center">
                                            @if ($isDocDone)
                                                <button type="button" @click="openDocModal(@js($docModalPayload))"
                                                        title="{{ $doc->name }}: {{ $docFileUrl ? 'Klik untuk lihat berkas' : 'Lengkap (klik untuk unggah/edit foto)' }}"
                                                        class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 inline-flex items-center justify-center shrink-0 cursor-pointer hover:ring-2 hover:ring-emerald-400 transition">
                                                    <x-icon name="check" class="w-3.5 h-3.5" />
                                                </button>
                                            @elseif ($de && $de->ownership === 'company')
                                                <button type="button" @click="openDocModal(@js($docModalPayload))"
                                                        title="{{ $doc->name }}: Diurus Perusahaan (klik untuk input)"
                                                        class="w-6 h-6 rounded-lg bg-sky-100 text-sky-700 inline-flex items-center justify-center shrink-0 cursor-pointer hover:ring-2 hover:ring-sky-400 transition">
                                                    <x-icon name="clock" class="w-3.5 h-3.5" />
                                                </button>
                                            @else
                                                <button type="button" @click="openDocModal(@js($docModalPayload))"
                                                        title="{{ $doc->name }}: Belum diserahkan (klik untuk input/upload)"
                                                        class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 inline-flex items-center justify-center shrink-0 cursor-pointer hover:ring-2 hover:ring-amber-400 transition">
                                                    <x-icon name="x" class="w-3.5 h-3.5" />
                                                </button>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-2.5">
                                        @if (! empty($nameWarns))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold"
                                                  title="{{ collect($nameWarns)->map(fn($w) => $w['source'] . ': ' . $w['printed_name'])->implode(' | ') }}">
                                                <x-icon name="alert-triangle" class="w-3 h-3 shrink-0" /> Beda Nama
                                            </span>
                                        @elseif ($vStatus === 'expired')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-semibold">Vaksin Exp</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 6 + $docItems->count() }}" class="px-4 py-10 text-center text-slate-500">Belum ada jemaah terdaftar di paket ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center gap-4 text-[11px] text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-emerald-100 text-emerald-700 inline-flex items-center justify-center"><x-icon name="check" class="w-3 h-3" /></span> Selesai</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-sky-100 text-sky-700 inline-flex items-center justify-center"><x-icon name="clock" class="w-3 h-3" /></span> Diurus Travel</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-amber-100 text-amber-800 inline-flex items-center justify-center"><x-icon name="x" class="w-3 h-3" /></span> Belum / Minta Jemaah</span>
                </div>
            </form>

        {{-- ================================================================
             TAB 2: ROOMING LIST & BLOCK SEAT PESAWAT
             ================================================================ --}}
        @elseif ($activeTab === 'room_seat')
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
                <form method="POST" action="{{ route('operations.room-seat.save', $selectedPackage) }}"
                      class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    @csrf
                    <div class="p-4 border-b border-slate-200 flex items-center justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm">Rooming List &amp; Block Seat Pesawat</h2>
                            <p class="text-xs text-slate-500">Keluarga (No. KK sama) otomatis berdekatan. <strong>Nomor Koper otomatis mengikuti Nomor Kamar.</strong></p>
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1.5 shrink-0">
                            <x-icon name="check" class="w-4 h-4" />
                            <span>Simpan</span>
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr>
                                    <th class="px-3 py-3 text-center w-10">No</th>
                                    <th class="px-3 py-3">Jemaah &amp; Keluarga</th>
                                    <th class="px-3 py-3 text-center">L/P</th>
                                    <th class="px-3 py-3">Tipe</th>
                                    <th class="px-3 py-3 w-24">No. Kamar</th>
                                    <th class="px-3 py-3 w-32">Hubungan</th>
                                    <th class="px-3 py-3 w-24">No. Seat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @php $kkCounts = $registrations->map(fn ($r) => $r->pilgrim?->no_kk)->filter()->countBy(); @endphp
                                @forelse ($registrations as $idx => $reg)
                                    @php
                                        $p = $reg->pilgrim;
                                        $isFamilyGroup = $p->no_kk && ($kkCounts[$p->no_kk] ?? 0) > 1;
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2.5 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-bold text-slate-900">{{ $p->full_name }}</div>
                                            <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                                                @if ($isFamilyGroup)
                                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-mono font-semibold text-[10px]">KK: {{ substr($p->no_kk, -6) }}</span>
                                                @endif
                                                @if ($reg->mahrom_name)
                                                    <span>Mahrom: {{ $reg->mahrom_name }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-center font-semibold">{{ $p->gender }}</td>
                                        <td class="px-3 py-2.5">
                                            <select name="rows[{{ $reg->id }}][room_type]" class="px-2 py-1.5 rounded-lg border border-slate-300 text-[11px] font-semibold uppercase bg-white">
                                                <option value="quad" @selected($reg->room_type === 'quad')>QUAD</option>
                                                <option value="triple" @selected($reg->room_type === 'triple')>TRIPLE</option>
                                                <option value="double" @selected($reg->room_type === 'double')>DOUBLE</option>
                                                <option value="quint" @selected($reg->room_type === 'quint')>QUINT</option>
                                            </select>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input type="text" name="rows[{{ $reg->id }}][room_number]" value="{{ $reg->room_number }}" placeholder="101"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-mono font-bold uppercase bg-white">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input type="text" name="rows[{{ $reg->id }}][seat_relation]" value="{{ $reg->seat_relation ?? ($reg->mahrom_relation ? strtoupper($reg->mahrom_relation) : ($isFamilyGroup ? 'KELUARGA' : 'SINGLE')) }}"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs uppercase bg-white">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input type="text" name="rows[{{ $reg->id }}][seat_number]" value="{{ $reg->seat_number }}" placeholder="14A"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-mono font-bold uppercase bg-white">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada jemaah terdaftar di paket ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>

                <div class="xl:col-span-1 xl:sticky xl:top-20 bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm">Ringkasan Kamar ({{ $roomGroups->count() }})</h3>
                        <p class="text-[11px] text-slate-500">Cetak PDF Roomlist &amp; Block Seat lewat tombol <strong>Cetak &amp; Export</strong> di kanan atas.</p>
                    </div>
                    <div class="space-y-2 max-h-[65vh] overflow-y-auto pr-1">
                        @forelse ($roomGroups as $roomNo => $members)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono font-bold text-xs text-emerald-700">KAMAR {{ $roomNo }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold">{{ $members->count() }} org</span>
                                </div>
                                <ul class="text-xs text-slate-700 space-y-0.5">
                                    @foreach ($members as $m)
                                        <li class="flex items-center justify-between gap-2">
                                            <span class="truncate">{{ $m->pilgrim->full_name }}</span>
                                            <span class="text-[10px] text-slate-400 shrink-0">{{ $m->pilgrim->gender }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @empty
                            <div class="py-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                                Belum ada Nomor Kamar yang diisi.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        {{-- ================================================================
             TAB 3: ID CARD KEMENHAJ & STIKER KOPER
             ================================================================ --}}
        @elseif ($activeTab === 'idcard')
            <form method="POST" action="{{ route('operations.idcard-luggage.save', $selectedPackage) }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                @csrf
                <div class="p-4 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-900 text-sm">ID Card SISKOPATUH (Kemenhaj) &amp; Nomor Koper</h2>
                        <p class="text-xs text-slate-500">
                            Hotel: <strong>{{ $selectedPackage->hotel_makkah ?: '-' }}</strong> / <strong>{{ $selectedPackage->hotel_madinah ?: '-' }}</strong>
                            • TL: <span class="font-mono">{{ $selectedPackage->tour_leader_phone ?: '-' }}</span>
                            • Muthawif: <span class="font-mono">{{ $selectedPackage->muthawif_phone ?: '-' }}</span>
                        </p>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1.5 shrink-0">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Simpan</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr>
                                <th class="px-3 py-3 text-center w-10">No</th>
                                <th class="px-3 py-3">Nama Sesuai Paspor</th>
                                <th class="px-3 py-3">No. Paspor</th>
                                <th class="px-3 py-3 w-24">No. Kamar</th>
                                <th class="px-3 py-3 w-32">No. Koper</th>
                                <th class="px-3 py-3 w-48">ID SISKOPATUH / NPU</th>
                                <th class="px-3 py-3 text-center w-16">Check</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($registrations as $idx => $reg)
                                @php
                                    $p = $reg->pilgrim;
                                    $pp = $reg->passport ?? $p->activePassport;
                                @endphp
                                <tr>
                                    <td class="px-3 py-2.5 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-2.5 font-bold text-slate-900 uppercase">{{ $pp?->passport_name ?: $p->full_name }}</td>
                                    <td class="px-3 py-2.5 font-mono font-semibold text-slate-700">{{ $pp?->passport_number ?? '-' }}</td>
                                    <td class="px-3 py-2.5 font-mono font-bold text-emerald-700">{{ $reg->room_number ?: '-' }}</td>
                                    <td class="px-3 py-2.5">
                                        <input type="text" name="rows[{{ $reg->id }}][luggage_number]" value="{{ $reg->luggage_number ?: $reg->room_number }}" placeholder="Ikut Kamar"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-mono font-bold uppercase bg-white">
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input type="text" name="rows[{{ $reg->id }}][kemenhaj_id]" value="{{ $reg->kemenhaj_id }}" placeholder="ID dari Kemenhaj..."
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-mono bg-white">
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <input type="checkbox" name="checked_ids[]" value="{{ $reg->id }}" @checked($reg->id_card_checked)
                                               class="w-4 h-4 rounded border-slate-300 text-emerald-600">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada jemaah terdaftar di paket ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

        {{-- ================================================================
             TAB 4: PENGURUSAN PASPOR & MODAL CETAK SURAT (BERSIH & FOKUS)
             ================================================================ --}}
        @elseif ($activeTab === 'passport')
            <div x-data="{
                    printModal: false,
                    targetRegId: null,
                    targetName: '',
                    targetNeedsNameAdd: false,
                    targetIsMinor: false,
                    showAdvanced: false,
                    officeId: @js((string) ($immigrationOffices->first()?->id ?? '')),
                    kemenagOffice: @js($letterDefaults['kemenag_office']),
                    letterNoKemenag: '',
                    letterNoKanim: '',
                    letterNoSpjj: '',
                    letterDate: @js(now()->format('Y-m-d')),
                    proxyName: @js($letterDefaults['proxy_name']),
                    proxyBirth: @js($letterDefaults['proxy_birth']),
                    proxyAddress: @js($letterDefaults['proxy_address']),
                    proxyNik: @js($letterDefaults['proxy_nik']),
                    proxyPurpose: 'pengambilan paspor saya',
                    openPrint(regId = null, name = '', needsNameAdd = false, isMinor = false) {
                        this.targetRegId = regId;
                        this.targetName = name;
                        this.targetNeedsNameAdd = needsNameAdd;
                        this.targetIsMinor = isMinor;
                        this.printModal = true;
                    },
                    buildQuery() {
                        const params = {
                            immigration_office_id: this.officeId || '',
                            kemenag_office: this.kemenagOffice || '',
                            letter_no_kemenag: this.letterNoKemenag || '',
                            letter_no_kanim: this.letterNoKanim || '',
                            letter_no_spjj: this.letterNoSpjj || '',
                            letter_date: this.letterDate || '',
                            proxy_name: this.proxyName || '',
                            proxy_birth: this.proxyBirth || '',
                            proxy_address: this.proxyAddress || '',
                            proxy_nik: this.proxyNik || '',
                            proxy_purpose: this.proxyPurpose || 'pengambilan paspor saya',
                        };
                        if (this.targetRegId) params.registration_id = this.targetRegId;
                        return '?' + new URLSearchParams(params).toString();
                    }
                 }">

                <form method="POST" action="{{ route('operations.easy-passport.save', $selectedPackage) }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    @csrf
                    <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm">Pengurusan Paspor &amp; Gelombang Easy Passport</h2>
                            <p class="text-xs text-slate-500">Centang jemaah yang masuk gelombang Easy Passport, lalu klik <strong>Cetak Surat</strong> untuk cetak massal (atau klik ikon printer per baris untuk satuan).</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="openPrint(null, '')"
                                    class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 inline-flex items-center gap-1.5">
                                <x-icon name="printer" class="w-4 h-4 shrink-0" />
                                <span>Cetak Surat</span>
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1.5">
                                <x-icon name="check" class="w-4 h-4 shrink-0" />
                                <span>Simpan ({{ $stats['easy_passport'] }})</span>
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr>
                                    <th class="px-3 py-3 text-center w-14">Easy PP</th>
                                    <th class="px-3 py-3">Nama Jemaah &amp; NIK</th>
                                    <th class="px-3 py-3">Pengurusan</th>
                                    <th class="px-3 py-3">No. Paspor &amp; Exp</th>
                                    <th class="px-3 py-3">Kelayakan (&ge; 6 Bln)</th>
                                    <th class="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($registrations as $reg)
                                    @php
                                        $p = $reg->pilgrim;
                                        $pp = $reg->passport ?? $p->activePassport;
                                        $pStatus = $reg->passportValidityStatus();
                                        $passportDoc = $reg->equipments->first(fn ($e) => $e->equipmentItem?->code === 'DOC-PASPOR');
                                        $wordCount = count(array_filter(preg_split('/\s+/', trim((string) $p->full_name))));
                                        $needsNameAdd = $wordCount < 2;
                                        $isMinor = ! is_null($p->age) && $p->age <= 17;
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2.5 text-center">
                                            <input type="checkbox" name="easy_ids[]" value="{{ $reg->id }}" @checked($reg->easy_passport_batch)
                                                   class="w-4 h-4 rounded border-slate-300 text-emerald-600">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-slate-900">{{ $p->full_name }}</span>
                                                @if ($needsNameAdd)
                                                    <span title="Nama kurang dari 2 suku kata — perlu Surat Penambahan Nama (Bin/Binti)"
                                                          class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">&lt; 2 Kata</span>
                                                @endif
                                                @if ($isMinor)
                                                    <span title="Usia <= 17 tahun — perlu Surat Pernyataan Orang Tua"
                                                          class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 text-[10px] font-bold">Anak &le;17 th</span>
                                                @endif
                                            </div>
                                            <div class="font-mono text-[11px] text-slate-500">
                                                {{ $p->nik }}
                                                @if ($reg->passport_letter_seq)
                                                    • <span class="text-emerald-700 font-semibold">No. Surat #{{ $reg->passport_letter_seq }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            @if ($passportDoc)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $passportDoc->ownership === 'company' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-600' }}">
                                                    {{ $passportDoc->ownership === 'company' ? 'Diurus Travel' : 'Sudah Punya' }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 font-mono">
                                            @if ($pp)
                                                <div class="font-bold text-slate-800">{{ $pp->passport_number }}</div>
                                                <div class="text-[11px] text-slate-500">Exp: {{ $pp->expiry_date?->format('d M Y') ?? '-' }}</div>
                                            @else
                                                <span class="text-slate-400 italic">Belum ada</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5">
                                            @if ($pStatus === 'valid')
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Valid (&ge; 6 Bln)</span>
                                            @elseif ($pStatus === 'expiring_soon')
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">&lt; 6 Bulan</span>
                                            @elseif ($pStatus === 'expired')
                                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-bold">Expired</span>
                                            @elseif ($pStatus === 'missing')
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">Buat Baru</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px]">Exp Kosong</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button" @click="openPrint({{ $reg->id }}, @js($p->full_name), {{ $needsNameAdd ? 'true' : 'false' }}, {{ $isMinor ? 'true' : 'false' }})" title="Cetak Surat Paspor Jemaah Ini"
                                                        class="w-8 h-8 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                                                    <x-icon name="printer" class="w-4 h-4" />
                                                </button>
                                                <a href="{{ route('registrations.show', $reg) }}" title="Input / Tautkan Paspor"
                                                   class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 inline-flex items-center justify-center hover:bg-emerald-100 shrink-0">
                                                    <x-icon name="id-card" class="w-4 h-4" />
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada jemaah terdaftar di paket ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>

                {{-- Modal Cetak Surat Paspor (Rapi, Satu Pintu untuk Satuan & Massal) --}}
                <div x-show="printModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
                    <div @click.away="printModal = false" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Cetak Surat Pengurusan Paspor</h3>
                                <p class="text-xs text-slate-500 mt-0.5"
                                   x-text="targetRegId ? ('Mode Satuan: ' + targetName) : 'Mode Massal: Jemaah yang dicentang Easy PP (atau semua jemaah paket)'"></p>
                            </div>
                            <button type="button" @click="printModal = false" title="Tutup" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                                <x-icon name="x" class="w-4 h-4" />
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kantor Imigrasi Tujuan (Kanim)</label>
                                <select x-model="officeId" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                                    @foreach ($immigrationOffices as $off)
                                        <option value="{{ $off->id }}">{{ $off->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Surat</label>
                                <input type="date" x-model="letterDate" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kemenag Kab/Kota</label>
                                <input type="text" x-model="kemenagOffice" placeholder="Sesuai Pengaturan..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                            </div>
                        </div>

                        {{-- Opsi Lanjutan (Tersembunyi default karena sudah otomatis dari Pengaturan) --}}
                        <div>
                            <button type="button" @click="showAdvanced = !showAdvanced" class="text-xs font-semibold text-emerald-700 hover:underline inline-flex items-center gap-1">
                                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform" ::class="showAdvanced ? 'rotate-90' : ''" />
                                <span x-text="showAdvanced ? 'Sembunyikan No. Surat Manual & Penerima Kuasa' : 'Ubah No. Surat Manual / Penerima Kuasa (opsional)'"></span>
                            </button>

                            <div x-show="showAdvanced" x-cloak class="mt-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                                <div class="grid grid-cols-3 gap-2">
                                    <input type="text" x-model="letterNoKemenag" placeholder="No. Kemenag (auto)" class="px-2 py-1.5 rounded-lg border border-slate-300 text-[11px] bg-white">
                                    <input type="text" x-model="letterNoKanim" placeholder="No. Kanim (auto)" class="px-2 py-1.5 rounded-lg border border-slate-300 text-[11px] bg-white">
                                    <input type="text" x-model="letterNoSpjj" placeholder="No. SPJJ (auto)" class="px-2 py-1.5 rounded-lg border border-slate-300 text-[11px] bg-white">
                                </div>
                                <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-200">
                                    <input type="text" x-model="proxyName" placeholder="Nama Penerima Kuasa" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] bg-white">
                                    <input type="text" x-model="proxyNik" placeholder="NIK Penerima Kuasa" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] font-mono bg-white">
                                    <input type="text" x-model="proxyBirth" placeholder="TTL Penerima Kuasa" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] bg-white">
                                    <input type="text" x-model="proxyAddress" placeholder="Alamat Penerima Kuasa" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] bg-white">
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-slate-100">
                            <a :href="'{{ route('print.ops.rekom-passport.pdf', $selectedPackage) }}' + buildQuery()" target="_blank"
                               class="p-3 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 transition flex items-center gap-2.5">
                                <x-icon name="file-text" class="w-4 h-4 shrink-0" />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold">Rekom Paspor (3 Hal)</div>
                                    <div class="text-[10px] opacity-90">Kemenag + Kanim + SPJJ</div>
                                </div>
                            </a>
                            <a :href="'{{ route('print.ops.surat-kuasa.pdf', $selectedPackage) }}' + buildQuery()" target="_blank"
                               class="p-3 rounded-xl border border-slate-300 text-slate-800 hover:bg-slate-50 transition flex items-center gap-2.5">
                                <x-icon name="printer" class="w-4 h-4 shrink-0 text-emerald-600" />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold">Surat Kuasa</div>
                                    <div class="text-[10px] text-slate-500">Pengambilan Paspor</div>
                                </div>
                            </a>
                            <a :href="'{{ route('print.ops.surat-pernyataan.pdf', $selectedPackage) }}' + buildQuery()" target="_blank"
                               class="p-3 rounded-xl border border-slate-300 text-slate-800 hover:bg-slate-50 transition flex items-center gap-2.5">
                                <x-icon name="file-check" class="w-4 h-4 shrink-0 text-emerald-600" />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold">Surat Pernyataan</div>
                                    <div class="text-[10px] text-slate-500">Pembuatan Paspor</div>
                                </div>
                            </a>
                            <a x-show="!targetRegId" :href="'{{ route('print.ops.easy-passport.pdf', $selectedPackage) }}' + buildQuery()" target="_blank"
                               class="p-3 rounded-xl border border-slate-300 text-slate-800 hover:bg-slate-50 transition flex items-center gap-2.5">
                                <x-icon name="clipboard-list" class="w-4 h-4 shrink-0 text-emerald-600" />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold">Daftar Easy Passport</div>
                                    <div class="text-[10px] text-slate-500">Pengajuan Kolektif</div>
                                </div>
                            </a>
                            <a :href="'{{ route('print.ops.surat-penambahan-nama.pdf', $selectedPackage) }}' + buildQuery()" target="_blank"
                               class="p-3 rounded-xl border transition flex items-center gap-2.5"
                               :class="targetNeedsNameAdd ? 'border-indigo-400 bg-indigo-50 text-indigo-900' : 'border-slate-300 text-slate-800 hover:bg-slate-50'">
                                <x-icon name="file-text" class="w-4 h-4 shrink-0 text-indigo-600" />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold flex items-center gap-1.5">
                                        <span>Penambahan Nama</span>
                                        <span x-show="targetNeedsNameAdd" x-cloak class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[9px]">Perlu</span>
                                    </div>
                                    <div class="text-[10px] text-slate-500">Khusus &lt; 2 Kata (Bin/Binti)</div>
                                </div>
                            </a>
                            <a :href="'{{ route('print.ops.surat-orang-tua.pdf', $selectedPackage) }}' + buildQuery()" target="_blank"
                               class="p-3 rounded-xl border transition flex items-center gap-2.5"
                               :class="targetIsMinor ? 'border-sky-400 bg-sky-50 text-sky-900' : 'border-slate-300 text-slate-800 hover:bg-slate-50'">
                                <x-icon name="users" class="w-4 h-4 shrink-0 text-sky-600" />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold flex items-center gap-1.5">
                                        <span>Pernyataan Orang Tua</span>
                                        <span x-show="targetIsMinor" x-cloak class="px-1.5 py-0.5 rounded bg-sky-600 text-white text-[9px]">Perlu</span>
                                    </div>
                                    <div class="text-[10px] text-slate-500">Khusus Anak &le; 17 Tahun</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- MODAL POPUP LIHAT / INPUT DOKUMEN CEPAT DARI MATRIKS --}}
    <div x-show="docModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/65 backdrop-blur-xs"
         @keydown.escape.window="docModalOpen = false">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden"
             @click.outside="docModalOpen = false">
            <div class="px-5 py-4 border-b border-slate-200 flex items-start justify-between gap-3 bg-slate-50/70">
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-sm truncate" x-text="docData.docName"></div>
                    <div class="text-xs text-slate-500 truncate" x-text="docData.pilgrimName + ' (' + docData.docCode + ')'"></div>
                </div>
                <button type="button" @click="docModalOpen = false" title="Tutup"
                        class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-100 inline-flex items-center justify-center shrink-0">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                {{-- Mode 1: Pratinjau Berkas (jika sudah ada file terunggah) --}}
                <div x-show="docData.fileUrl && !docEditMode" class="space-y-3">
                    <template x-if="!docData.isPdf">
                        <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex items-center justify-center max-h-[55vh]">
                            <img :src="docData.fileUrl" :alt="docData.docName" class="max-h-[55vh] w-auto object-contain">
                        </div>
                    </template>
                    <template x-if="docData.isPdf">
                        <div class="p-6 rounded-xl border border-rose-200 bg-rose-50 text-center space-y-2">
                            <div class="font-bold text-rose-700 text-sm">Berkas PDF Tersimpan</div>
                            <a :href="docData.fileUrl" target="_blank"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">
                                <x-icon name="eye" class="w-4 h-4" /> Buka File PDF
                            </a>
                        </div>
                    </template>

                    <div x-show="docData.printedName || docData.notes" class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-1">
                        <div x-show="docData.printedName">Nama di dokumen: <strong x-text="docData.printedName"></strong></div>
                        <div x-show="docData.notes">Catatan: <span x-text="docData.notes"></span></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <a :href="docData.fileUrl" target="_blank"
                           class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5">
                            <x-icon name="eye" class="w-4 h-4" /> Buka Ukuran Penuh
                        </a>
                        <button type="button" @click="docEditMode = true"
                                class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 cursor-pointer">
                            Ganti Foto / Edit Status
                        </button>
                    </div>
                </div>

                {{-- Mode 2: Form Input / Upload Cepat (jika belum ada file atau klik Ganti/Edit) --}}
                <form x-show="docEditMode || !docData.fileUrl" method="POST" :action="docData.action" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    {{-- Tampilkan foto arsip di atas form agar admin bisa membaca tanggal/nomor langsung dari foto! --}}
                    <div x-show="docData.fileUrl && !docData.isPdf" class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex items-center justify-center max-h-56 relative">
                        <img :src="docData.fileUrl" :alt="docData.docName" class="max-h-56 w-auto object-contain">
                        <a :href="docData.fileUrl" target="_blank" title="Buka Ukuran Penuh"
                           class="absolute top-2 right-2 px-2 py-1 rounded-lg bg-slate-900/75 text-white text-[10px] font-semibold hover:bg-slate-900">
                            Perbesar
                        </a>
                    </div>

                    {{-- Kolom Khusus PASPOR (DOC-PASPOR) --}}
                    <div x-show="docData.docCode === 'DOC-PASPOR'" class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-2.5">
                        <div class="text-xs font-bold text-emerald-900">Data Paspor Jemaah</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nomor Paspor</label>
                                <input type="text" name="passport_number" x-model="docData.passportNumber" placeholder="Contoh: Y2532958"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono uppercase bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nama di Paspor</label>
                                <input type="text" name="passport_name" x-model="docData.passportName" placeholder="Sesuai halaman paspor"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs uppercase bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Tgl Terbit (DOI)</label>
                                <input type="date" name="passport_issue_date" x-model="docData.passportIssueDate"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Berlaku Sampai (Expired / DOE)</label>
                                <input type="date" name="passport_expiry_date" x-model="docData.passportExpiryDate"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Kantor / Kota Penerbit Paspor</label>
                                <input type="text" name="passport_issuing_office" x-model="docData.passportOffice" placeholder="Contoh: CIREBON / TEGAL"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs uppercase bg-white">
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Khusus VAKSIN MENINGITIS (DOC-VAKSIN) --}}
                    <div x-show="docData.docCode === 'DOC-VAKSIN'" class="p-3.5 rounded-xl bg-sky-50/60 border border-sky-200 space-y-2.5">
                        <div class="text-xs font-bold text-sky-900">Data Vaksin Meningitis (Baca Langsung dari Foto di Atas)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Status Vaksin</label>
                                <select name="vaccine_status" x-model="docData.vaccineStatus"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                                    <option value="aktif">Aktif</option>
                                    <option value="belum">Belum Vaksin</option>
                                    <option value="expired">Expired</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Berlaku Sampai (Expired)</label>
                                <input type="date" name="vaccine_expiry_date" x-model="docData.vaccineExpiryDate"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Dosis / Jenis Vaksin</label>
                                <input type="text" name="vaccine_doses" x-model="docData.vaccineDoses" placeholder="Contoh: Meningitis + Polio"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3 flex-wrap p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                            <input type="checkbox" name="is_submitted" value="1" x-model="docData.isDone"
                                   class="w-4 h-4 rounded border-slate-300 text-emerald-600">
                            <span>Tandai Dokumen Selesai / Diterima</span>
                        </label>
                        <select name="ownership" x-model="docData.ownership"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold bg-white">
                            <option value="self">Sudah Punya (Minta Berkas)</option>
                            <option value="company">Diurus Perusahaan</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-slate-700">Foto / Scan Dokumen (Kamera atau Galeri/PDF)</label>
                        <input type="file" name="file" x-ref="modalDocInput" class="hidden">
                        <div class="flex items-center gap-2">
                            <label title="Foto Langsung (Kamera)"
                                   class="flex-1 py-2.5 px-3 rounded-xl bg-emerald-600 text-white text-xs font-semibold inline-flex items-center justify-center gap-2 hover:bg-emerald-700 cursor-pointer">
                                <x-icon name="camera" class="w-4 h-4" />
                                <span>Kamera</span>
                                <input type="file" accept="image/*" capture="environment" class="hidden" @change="handleDocFile($event)">
                            </label>
                            <label title="Pilih dari Galeri / PDF"
                                   class="flex-1 py-2.5 px-3 rounded-xl bg-white border border-emerald-300 text-emerald-700 text-xs font-semibold inline-flex items-center justify-center gap-2 hover:bg-emerald-50 cursor-pointer">
                                <x-icon name="image" class="w-4 h-4" />
                                <span>Galeri / PDF</span>
                                <input type="file" accept="image/*,.pdf" class="hidden" @change="handleDocFile($event)">
                            </label>
                        </div>

                        <div x-show="newFileName" x-cloak class="flex items-center gap-2.5 p-2 rounded-xl bg-emerald-50 border border-emerald-200">
                            <template x-if="!newFileIsPdf && newFilePreview">
                                <img :src="newFilePreview" alt="Preview" class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0">
                            </template>
                            <template x-if="newFileIsPdf">
                                <div class="w-12 h-12 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 flex items-center justify-center text-[10px] font-bold shrink-0">PDF</div>
                            </template>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-semibold text-slate-800 truncate" x-text="newFileName"></div>
                                <div class="text-[11px] text-emerald-700">Siap diunggah saat klik Simpan</div>
                            </div>
                            <button type="button" @click="clearNewDocFile()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 inline-flex items-center justify-center">
                                <x-icon name="x" class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama di Dokumen (opsional)</label>
                            <input type="text" name="printed_name" x-model="docData.printedName" placeholder="Cek beda ejaan..."
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan (opsional)</label>
                            <input type="text" name="notes" x-model="docData.notes" placeholder="Catatan singkat..."
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                        <a :href="docData.detailUrl" class="text-xs font-semibold text-emerald-700 hover:underline">Buka Detail Registrasi</a>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="docData.fileUrl ? (docEditMode = false) : (docModalOpen = false)"
                                    class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1.5 cursor-pointer">
                                <x-icon name="check" class="w-4 h-4" />
                                <span>Simpan Dokumen</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
