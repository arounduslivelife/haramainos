<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Pendaftaran &amp; Pernyataan Kesehatan — {{ $registration->registration_no }}</title>
    @php
        $p = $registration->pilgrim;
        $pp = $registration->passport ?? $p->activePassport;
        $histMap = ['belum' => 'Belum', '1_kali' => '1 Kali', '2_kali' => '2 Kali', 'lebih_3_kali' => 'Lebih dari 3 Kali'];
        $hasHeaderImg = ! empty($travel['header_abs_path']);
        $hasFooterImg = ! empty($travel['footer_abs_path']);
        $brand = $travel['brand_color'] ?? '#065f46';
        $cityDate = trim(($travel['city'] ?: '') . ($travel['city'] ? ', ' : '') . now()->translatedFormat('d F Y'));
        $passportDisplayName = $pp?->passport_name ?: $p->full_name;
    @endphp
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5px;
            color: #111827;
            margin: 0;
            padding: 0;
            background: #ffffff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .sheet {
            width: 210mm;
            min-height: 296mm;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            page-break-after: always;
            break-after: page;
        }
        .sheet:last-child {
            page-break-after: auto;
            break-after: auto;
        }
        .sheet-header img {
            display: block;
            width: 100%;
            max-height: 110px;
            object-fit: cover;
        }
        .sheet-footer img {
            display: block;
            width: 100%;
            max-height: 55px;
            object-fit: cover;
        }
        .kop-fallback {
            padding: 18px 28px 12px;
            border-bottom: 2.5px solid {{ $brand }};
            margin-bottom: 8px;
        }
        .brand {
            font-size: 16px;
            font-weight: 700;
            color: {{ $brand }};
            text-transform: uppercase;
        }
        .ppiu {
            font-size: 10px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
        }
        .sub {
            font-size: 9px;
            color: #475569;
            margin-top: 2px;
        }
        .sheet-body {
            flex: 1;
            padding: 12px 32px 10px;
        }
        .doc-title {
            text-align: center;
            font-size: 13.5px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.4px;
            margin: 4px 0 3px;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 10px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 2px;
        }
        .regno {
            text-align: center;
            font-size: 9.5px;
            color: {{ $brand }};
            font-weight: 700;
            margin-bottom: 12px;
        }

        /* Tabel Halaman 1 */
        table.form {
            width: 100%;
            border-collapse: collapse;
        }
        table.form td {
            padding: 4.5px 6px;
            border-bottom: 1px solid #cbd5e1;
            vertical-align: top;
            font-size: 10.5px;
        }
        table.form td.no {
            width: 24px;
            color: #475569;
            font-weight: 700;
        }
        table.form td.lbl {
            width: 31%;
            color: #1e293b;
            font-weight: 700;
        }
        table.form td.colon {
            width: 12px;
            text-align: center;
            color: #475569;
        }
        table.form td.val {
            color: #0f172a;
        }

        .statement {
            margin-top: 14px;
            font-size: 10.5px;
            line-height: 1.5;
            color: #111827;
            text-align: justify;
        }
        .sign-table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            font-size: 10.5px;
            vertical-align: top;
        }
        .sign-space {
            height: 54px;
        }

        /* Halaman 2: Surat Pernyataan Kesehatan */
        table.ident {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 10px;
        }
        table.ident td {
            padding: 2.5px 4px;
            font-size: 10.5px;
            vertical-align: top;
        }
        table.ident td.ilbl {
            width: 31%;
            font-weight: 600;
        }
        table.ident td.icolon {
            width: 14px;
            text-align: center;
        }
        table.health {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        table.health th,
        table.health td {
            border: 1px solid #111827;
            padding: 5.5px 7px;
            font-size: 10px;
            vertical-align: middle;
        }
        table.health th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
            font-size: 9.5px;
        }
        table.health td.col-q {
            width: 47%;
            line-height: 1.38;
        }
        table.health td.col-chk {
            width: 8%;
            text-align: center;
        }
        table.health td.col-note {
            width: 37%;
            vertical-align: top;
            line-height: 1.35;
        }
        .chk-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            border: 1.4px solid #111827;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
            background: #ffffff;
        }
        .chk-box.checked {
            background: #ecfdf5;
            border-color: #065f46;
            color: #065f46;
        }
        .note-hint {
            font-size: 8.5px;
            color: #64748b;
            margin-bottom: 2px;
        }
        .note-val {
            font-size: 10px;
            font-weight: 600;
            color: #0f172a;
        }
        .health-sign {
            margin-top: 18px;
            width: 100%;
            border-collapse: collapse;
        }
        .health-sign td {
            vertical-align: top;
            font-size: 10.5px;
        }
        .footer-fallback {
            padding: 8px 32px 14px;
            border-top: 1.5px solid #e2e8f0;
            font-size: 9px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    {{-- ================================================================
         HALAMAN 1: FORMULIR PENDAFTARAN UMROH / HAJI
         ================================================================ --}}
    <div class="sheet">
        <div class="sheet-header">
            @if ($hasHeaderImg)
                <img src="{{ $travel['header_abs_path'] }}" alt="Kop Surat">
            @else
                <div class="kop-fallback">
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            @if (! empty($travel['logo_abs_path']))
                                <td style="width:54px; vertical-align:middle; text-align:left;">
                                    <img src="{{ $travel['logo_abs_path'] }}" alt="Logo" style="width:46px; height:46px; object-fit:contain;">
                                </td>
                            @endif
                            <td style="text-align:{{ ! empty($travel['logo_abs_path']) ? 'left' : 'center' }}; vertical-align:middle;">
                                <div class="brand">{{ $travel['name'] }}</div>
                                @if (! empty($travel['ppiu']))
                                    <div class="ppiu">NO. PPIU : {{ $travel['ppiu'] }}</div>
                                @endif
                                <div class="sub">
                                    {{ $travel['address'] }} • Telp: {{ $travel['phone'] }} • {{ $travel['email'] }}
                                    @if (! empty($travel['website'])) • {{ $travel['website'] }} @endif
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            @endif
        </div>

        <div class="sheet-body">
            <div class="doc-title">FORMULIR PENDAFTARAN {{ strtoupper($registration->package->type) }}</div>
            <div class="doc-subtitle">
                {{ strtoupper($travel['name']) }}
                @if (! empty($travel['ppiu'])) • PPIU : {{ $travel['ppiu'] }} @endif
            </div>
            <div class="regno">No. Registrasi: {{ $registration->registration_no }} • Tanggal: {{ $registration->created_at->format('d/m/Y') }}</div>

            <table class="form">
                <tr><td class="no">1.</td><td class="lbl">NAMA LENGKAP</td><td class="colon">:</td><td class="val"><strong>{{ strtoupper($p->full_name) }}</strong> (NIK: {{ $p->nik }})</td></tr>
                <tr><td class="no">2.</td><td class="lbl">TEMPAT / TANGGAL LAHIR</td><td class="colon">:</td><td class="val">{{ $p->birth_place ?? '-' }}, {{ $p->birth_date?->translatedFormat('d F Y') ?? '-' }}</td></tr>
                <tr><td class="no">3.</td><td class="lbl">JENIS KELAMIN</td><td class="colon">:</td><td class="val">{{ $p->gender === 'P' ? 'Perempuan' : 'Laki-laki' }}</td></tr>
                <tr><td class="no">4.</td><td class="lbl">ALAMAT LENGKAP</td><td class="colon">:</td><td class="val">{{ $p->address ?? '-' }}</td></tr>
                <tr><td class="no">5.</td><td class="lbl">NO. TELP / WHATSAPP</td><td class="colon">:</td><td class="val">{{ $p->phone ?? '-' }}</td></tr>
                <tr><td class="no">6.</td><td class="lbl">PEKERJAAN</td><td class="colon">:</td><td class="val">{{ $p->occupation ?? '-' }}</td></tr>
                <tr><td class="no">7.</td><td class="lbl">NAMA MAHROM</td><td class="colon">:</td><td class="val">{{ $registration->mahrom_name ?? '-' }}</td></tr>
                <tr><td class="no">8.</td><td class="lbl">HUBUNGAN MAHROM</td><td class="colon">:</td><td class="val">{{ $registration->mahrom_relation ?? '-' }}</td></tr>
                <tr><td class="no">9.</td><td class="lbl">NAMA AYAH KANDUNG</td><td class="colon">:</td><td class="val">{{ $p->father_name ?? '-' }}</td></tr>
                <tr><td class="no">10.</td><td class="lbl">NAMA IBU KANDUNG</td><td class="colon">:</td><td class="val">{{ $p->mother_name ?? '-' }}</td></tr>
                <tr><td class="no">11.</td><td class="lbl">NAMA KAKEK</td><td class="colon">:</td><td class="val">{{ $p->grandfather_name ?? '-' }}</td></tr>
                <tr><td class="no">12.</td><td class="lbl">SUDAH PERNAH HAJI</td><td class="colon">:</td><td class="val">{{ $histMap[$p->haji_history ?? 'belum'] ?? 'Belum' }}</td></tr>
                <tr><td class="no">13.</td><td class="lbl">SUDAH PERNAH UMROH</td><td class="colon">:</td><td class="val">{{ $histMap[$p->umroh_history ?? 'belum'] ?? 'Belum' }}</td></tr>
                <tr><td class="no">14.</td><td class="lbl">PERNAH MEMILIKI PASPOR</td><td class="colon">:</td><td class="val">{{ $pp ? 'Ya — No. ' . $pp->passport_number . ($pp->expiry_date ? ' (Exp: ' . $pp->expiry_date->format('d/m/Y') . ')' : '') : 'Tidak / Belum Ada' }}</td></tr>
                <tr><td class="no">15.</td><td class="lbl">PROGRAM PAKET</td><td class="colon">:</td><td class="val"><strong>{{ $registration->package->name }}</strong> (Berangkat: {{ $registration->package->departure_date->translatedFormat('d F Y') }})</td></tr>
                <tr><td class="no">16.</td><td class="lbl">TIPE KAMAR</td><td class="colon">:</td><td class="val">{{ strtoupper($registration->room_type) }}</td></tr>
                <tr><td class="no">17.</td><td class="lbl">RIWAYAT PENYAKIT</td><td class="colon">:</td><td class="val">{{ $p->medical_history ?: 'Tidak Ada' }}</td></tr>
                <tr><td class="no">18.</td><td class="lbl">MENGGUNAKAN KURSI RODA</td><td class="colon">:</td><td class="val">{{ $registration->needs_wheelchair ? 'Ya' : 'Tidak' }}</td></tr>
                <tr><td class="no">19.</td><td class="lbl">REFERENSI / SUMBER INFO</td><td class="colon">:</td><td class="val">{{ $registration->referral_source ?? '-' }}{{ $registration->referral_name ? ' — ' . $registration->referral_name : '' }}</td></tr>
            </table>

            <div class="statement">
                Dengan ini saya menyatakan akan turut serta dalam rombongan {{ ucfirst($registration->package->type) }} bersama
                <strong>{{ $travel['name'] }}</strong>, dan akan mematuhi seluruh peraturan serta kebijakan yang berlaku.
            </div>

            <table class="sign-table">
                <tr>
                    <td>
                        &nbsp;<br>
                        Petugas Pendaftaran
                        <div class="sign-space"></div>
                        <strong>( {{ $registration->registrar?->name ?? 'Admin' }} )</strong>
                    </td>
                    <td>
                        {{ $cityDate }}<br>
                        Calon Jamaah {{ ucfirst($registration->package->type) }}
                        <div class="sign-space"></div>
                        <strong>( {{ $p->full_name }} )</strong>
                    </td>
                </tr>
            </table>
        </div>

        <div class="sheet-footer">
            @if ($hasFooterImg)
                <img src="{{ $travel['footer_abs_path'] }}" alt="Footer Surat">
            @else
                <div class="footer-fallback">
                    {{ $travel['name'] }} • {{ $travel['address'] }} @if (! empty($travel['website'])) • {{ $travel['website'] }} @endif
                </div>
            @endif
        </div>
    </div>

    {{-- ================================================================
         HALAMAN 2: SURAT PERNYATAAN KESEHATAN JAMAAH
         ================================================================ --}}
    <div class="sheet">
        <div class="sheet-header">
            @if ($hasHeaderImg)
                <img src="{{ $travel['header_abs_path'] }}" alt="Kop Surat">
            @else
                <div class="kop-fallback">
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            @if (! empty($travel['logo_abs_path']))
                                <td style="width:54px; vertical-align:middle; text-align:left;">
                                    <img src="{{ $travel['logo_abs_path'] }}" alt="Logo" style="width:46px; height:46px; object-fit:contain;">
                                </td>
                            @endif
                            <td style="text-align:{{ ! empty($travel['logo_abs_path']) ? 'left' : 'center' }}; vertical-align:middle;">
                                <div class="brand">{{ $travel['name'] }}</div>
                                @if (! empty($travel['ppiu']))
                                    <div class="ppiu">NO. PPIU : {{ $travel['ppiu'] }}</div>
                                @endif
                                <div class="sub">
                                    {{ $travel['address'] }} • Telp: {{ $travel['phone'] }} • {{ $travel['email'] }}
                                    @if (! empty($travel['website'])) • {{ $travel['website'] }} @endif
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            @endif
        </div>

        <div class="sheet-body">
            <div class="doc-title" style="margin-bottom: 12px;">SURAT PERNYATAAN KESEHATAN</div>

            <div style="font-size: 10.5px;">Yang bertanda tangan di bawah ini, saya :</div>

            <table class="ident">
                <tr>
                    <td class="ilbl">Nama Lengkap sesuai Paspor</td>
                    <td class="icolon">:</td>
                    <td><strong>{{ strtoupper($passportDisplayName) }}</strong></td>
                </tr>
                <tr>
                    <td class="ilbl">Jamaah Grup Keberangkatan</td>
                    <td class="icolon">:</td>
                    <td><strong>{{ $registration->package->name }}</strong> ({{ $registration->package->departure_date->translatedFormat('d F Y') }})</td>
                </tr>
                <tr>
                    <td class="ilbl">Tempat / Tanggal Lahir</td>
                    <td class="icolon">:</td>
                    <td>{{ $p->birth_place ?? '-' }}, {{ $p->birth_date?->translatedFormat('d F Y') ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="ilbl">Usia</td>
                    <td class="icolon">:</td>
                    <td>{{ ! is_null($p->age) ? $p->age . ' Tahun' : '-' }}</td>
                </tr>
                <tr>
                    <td class="ilbl">No. HP (WhatsApp)</td>
                    <td class="icolon">:</td>
                    <td>{{ $p->phone ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="ilbl">Jenis Kelamin</td>
                    <td class="icolon">:</td>
                    <td>
                        @if ($p->gender === 'P')
                            <span style="text-decoration: line-through; color: #94a3b8;">Laki-laki</span> / <strong>Perempuan</strong>
                        @else
                            <strong>Laki-laki</strong> / <span style="text-decoration: line-through; color: #94a3b8;">Perempuan</span>
                        @endif
                    </td>
                </tr>
            </table>

            <div style="font-size: 10.5px; margin-top: 6px;">Dengan ini menyatakan riwayat kesehatan saya, berupa :</div>

            <table class="health">
                <thead>
                    <tr>
                        <th>Pertanyaan</th>
                        <th>Ya</th>
                        <th>Tidak</th>
                        <th>Penjelasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($healthQuestions as $qKey => $qMeta)
                        @php $ans = $healthAnswers[$qKey]; @endphp
                        <tr>
                            <td class="col-q">{{ $qMeta['label'] }}</td>
                            <td class="col-chk">
                                <span class="chk-box {{ $ans['answer'] === 'ya' ? 'checked' : '' }}">
                                    {!! $ans['answer'] === 'ya' ? '&#10003;' : '&nbsp;' !!}
                                </span>
                            </td>
                            <td class="col-chk">
                                <span class="chk-box {{ $ans['answer'] === 'tidak' ? 'checked' : '' }}">
                                    {!! $ans['answer'] === 'tidak' ? '&#10003;' : '&nbsp;' !!}
                                </span>
                            </td>
                            <td class="col-note">
                                <div class="note-hint">Jelaskan jika jawabannya "{{ $qMeta['explain_on'] }}" :</div>
                                @if ($ans['note'] !== '')
                                    <div class="note-val">{{ $ans['note'] }}</div>
                                @else
                                    <div style="height: 12px;"></div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="statement" style="margin-top: 12px;">
                Demikian <strong>Surat Pernyataan Riwayat Kesehatan</strong> ini saya buat berdasarkan kondisi sadar, jujur, penuh tanggung jawab dan tidak berada di bawah paksaan dari pihak manapun.
            </div>
            <div class="statement" style="margin-top: 8px;">
                Apabila saya menderita sakit saat kegiatan {{ ucfirst($registration->package->type) }} (Keberangkatan, selama di Tanah Suci, hingga waktu Kepulangan) dan tidak termasuk dalam fasilitas Asuransi, maka saya bersedia menanggung seluruh biaya terkait pengobatan / perawatan saya selama di Tanah Suci.
            </div>

            <table class="health-sign">
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: center;">
                        {{ $cityDate }}<br>
                        Yang Menyatakan,
                        <div class="sign-space"></div>
                        <strong>( {{ $p->full_name }} )</strong>
                    </td>
                </tr>
            </table>
        </div>

        <div class="sheet-footer">
            @if ($hasFooterImg)
                <img src="{{ $travel['footer_abs_path'] }}" alt="Footer Surat">
            @else
                <div class="footer-fallback">
                    {{ $travel['name'] }} • {{ $travel['address'] }} @if (! empty($travel['website'])) • {{ $travel['website'] }} @endif
                </div>
            @endif
        </div>
    </div>
</body>
</html>
