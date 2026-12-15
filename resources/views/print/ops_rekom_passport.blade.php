<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Rekomendasi &amp; Jaminan Paspor — {{ $package->code }}</title>
    @php
        $brand = $travel['brand_color'] ?? '#065f46';

        // Hitung warna tint cerah + teks gelap kontras dari warna brand
        $hex = ltrim($brand, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        // Blok utama: lebih cerah & hidup (mix 48% putih)
        $softBrand = sprintf('#%02x%02x%02x',
            (int) round($r + (255 - $r) * 0.48),
            (int) round($g + (255 - $g) * 0.48),
            (int) round($b + (255 - $b) * 0.48)
        );
        // Strip aksen kiri & lipatan: lebih tegas (mix 22% putih)
        $midBrand = sprintf('#%02x%02x%02x',
            (int) round($r + (255 - $r) * 0.22),
            (int) round($g + (255 - $g) * 0.22),
            (int) round($b + (255 - $b) * 0.22)
        );
        // Warna teks & lingkaran logo: versi gelap kontras agar selalu tajam dibaca
        $darkBrand = sprintf('#%02x%02x%02x',
            (int) round($r * 0.62),
            (int) round($g * 0.62),
            (int) round($b * 0.62)
        );

        // SVG Header Pita Geometris Berlapis (tajam 100% vektor di DomPDF)
        $headerSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 116" width="800" height="116" preserveAspectRatio="none">'
            // Pita abu kiri luar
            . '<rect x="0" y="28" width="52" height="38" fill="#9ca3af"/>'
            // Pita abu muda kanan (area telepon)
            . '<rect x="520" y="30" width="280" height="36" fill="#eef1f4"/>'
            // Pita abu sedang tengah dengan potongan miring melengkung
            . '<path d="M 320 28 L 598 28 L 570 60 Q 562 66 548 66 L 310 66 Z" fill="#9ca3af"/>'
            // Lipatan kecil di belakang sudut kanan atas blok utama
            . '<polygon points="352,8 366,28 340,28" fill="' . $midBrand . '"/>'
            // Blok utama kiri melengkung diagonal (warna cerah)
            . '<path d="M 44 8 L 352 8 L 312 80 Q 300 96 276 96 L 44 96 Z" fill="' . $softBrand . '"/>'
            // Strip aksen vertikal kiri blok utama
            . '<rect x="44" y="8" width="12" height="88" fill="' . $midBrand . '"/>'
            . '</svg>';
        $headerSvgUri = 'data:image/svg+xml;base64,' . base64_encode($headerSvg);

        // SVG Footer Pita Geometris Berlapis Serasi
        $footerSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 44" width="800" height="44" preserveAspectRatio="none">'
            . '<rect x="0" y="18" width="800" height="26" fill="#eef1f4"/>'
            . '<path d="M 0 18 L 260 18 L 242 44 L 0 44 Z" fill="#9ca3af"/>'
            . '<path d="M 520 12 Q 532 4 548 4 L 800 4 L 800 44 L 496 44 Z" fill="' . $softBrand . '"/>'
            . '<rect x="788" y="4" width="12" height="40" fill="' . $darkBrand . '"/>'
            . '</svg>';
        $footerSvgUri = 'data:image/svg+xml;base64,' . base64_encode($footerSvg);

        // Ikon kecil vektor (Telepon, Email, Lokasi)
        $phoneIcon = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#64748b" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M8.5 7.5c.4-.4 1-.4 1.4 0l1.2 1.2c.3.3.3.9 0 1.2l-.7.7c.7 1.3 1.7 2.3 3 3l.7-.7c.3-.3.9-.3 1.2 0l1.2 1.2c.4.4.4 1 0 1.4-.9.9-2.2 1.1-3.4.5-2.3-1.1-4.1-2.9-5.2-5.2-.6-1.2-.4-2.5.6-3.3z"/></svg>');
        $mailIcon = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#64748b" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><rect x="6.5" y="8.5" width="11" height="7" rx="1"/><path d="m7 9 5 3.5L17 9"/></svg>');
        $pinIcon = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#64748b" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 17s-3.5-3.1-3.5-6a3.5 3.5 0 1 1 7 0c0 2.9-3.5 6-3.5 6z"/><circle cx="12" cy="11" r="1.2"/></svg>');
    @endphp
    <style>
        @page {
            margin: 138px 42px 68px 42px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10.5px;
            color: #111827;
            margin: 0;
            padding: 0;
            line-height: 1.48;
        }

        /* HEADER TETAP DI SETIAP HALAMAN */
        header {
            position: fixed;
            top: -138px;
            left: -42px;
            right: -42px;
            height: 126px;
        }
        .header-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 116px;
        }
        .header-custom {
            width: 100%;
            max-height: 120px;
            object-fit: cover;
        }
        .hdr-left {
            position: absolute;
            top: 15px;
            left: 62px;
            width: 245px;
        }
        .hdr-left-table {
            width: 100%;
            border-collapse: collapse;
        }
        .hdr-logo-img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: contain;
            background: #ffffff;
            border: 2px solid {{ $darkBrand }};
            padding: 2px;
        }
        .hdr-logo-mono-tbl {
            width: 48px;
            height: 48px;
            border-radius: 24px;
            background: {{ $darkBrand }};
            border-collapse: collapse;
        }
        .hdr-logo-mono-tbl td {
            color: #ffffff;
            font-size: 20px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            padding: 0;
        }
        .hdr-brand {
            font-size: 11.5px;
            font-weight: bold;
            color: {{ $darkBrand }};
            text-transform: uppercase;
            line-height: 1.2;
        }
        .hdr-ppiu {
            font-size: 8px;
            font-weight: bold;
            color: {{ $darkBrand }};
            margin-top: 3px;
        }
        .hdr-phone {
            position: absolute;
            top: 37px;
            right: 26px;
            font-size: 9.5px;
            font-weight: bold;
            color: #475569;
        }
        .hdr-contacts {
            position: absolute;
            top: 72px;
            left: 315px;
            right: 22px;
            font-size: 8px;
            color: #475569;
        }
        .hdr-contacts table {
            width: 100%;
            border-collapse: collapse;
        }
        .hdr-contacts td {
            vertical-align: middle;
            padding-right: 10px;
        }
        .ico {
            width: 14px;
            height: 14px;
            vertical-align: middle;
        }
        .ftr-right {
            position: absolute;
            bottom: 7px;
            right: 24px;
            font-size: 8px;
            color: {{ $darkBrand }};
            font-weight: bold;
            text-align: right;
        }

        /* FOOTER TETAP DI SETIAP HALAMAN */
        footer {
            position: fixed;
            bottom: -68px;
            left: -42px;
            right: -42px;
            height: 52px;
        }
        .footer-bg {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 44px;
        }
        .footer-custom {
            width: 100%;
            max-height: 50px;
            object-fit: cover;
        }
        .ftr-left {
            position: absolute;
            bottom: 7px;
            left: 24px;
            font-size: 8px;
            color: #ffffff;
            font-weight: bold;
        }

        /* ISI SURAT */
        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .basmalah {
            text-align: center;
            font-size: 11px;
            font-style: italic;
            color: {{ $brand }};
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        .doc-title {
            font-size: 13.5px;
            font-weight: bold;
            text-align: center;
            text-decoration: underline;
            letter-spacing: 0.5px;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .doc-no {
            font-size: 10px;
            text-align: center;
            color: #334155;
            margin-bottom: 14px;
        }
        .meta-table { width: 100%; margin-bottom: 12px; }
        .meta-table td { vertical-align: top; padding: 1.5px 0; }
        .bio-table { width: 100%; margin: 8px 0 12px 16px; }
        .bio-table td { vertical-align: top; padding: 2.5px 4px; }
        .bio-label { width: 25%; }
        .bio-sep { width: 3%; }
        .sign-wrap { width: 100%; margin-top: 20px; }
        .sign-wrap td { width: 50%; vertical-align: top; }
        ol.guarantee { margin: 6px 0 12px; padding-left: 20px; }
        ol.guarantee li { margin-bottom: 4px; text-align: justify; }
    </style>
</head>
<body>
    {{-- HEADER DEKORATIF (CUSTOM GAMBAR ATAU PITA GEOMETRIS OTOMATIS) --}}
    <header>
        @if (! empty($travel['header_abs_path']))
            <img src="{{ $travel['header_abs_path'] }}" alt="Header Kop" class="header-custom">
        @else
            <img src="{{ $headerSvgUri }}" alt="" class="header-bg">
            <div class="hdr-left">
                <table class="hdr-left-table">
                    <tr>
                        <td style="width:56px; vertical-align:middle;">
                            @if (! empty($travel['logo_abs_path']))
                                <img src="{{ $travel['logo_abs_path'] }}" alt="Logo" class="hdr-logo-img">
                            @else
                                <table class="hdr-logo-mono-tbl"><tr><td>{{ strtoupper(substr($travel['name'], 0, 1)) }}</td></tr></table>
                            @endif
                        </td>
                        <td style="vertical-align:middle; padding-left:6px;">
                            <div class="hdr-brand">{{ $travel['name'] }}</div>
                            @if (! empty($travel['ppiu']))
                                <div class="hdr-ppiu">NO PPIU : {{ $travel['ppiu'] }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
            <div class="hdr-phone">
                <table style="border-collapse:collapse;"><tr>
                    <td style="padding-right:5px; vertical-align:middle;"><img src="{{ $phoneIcon }}" alt="" class="ico"></td>
                    <td style="vertical-align:middle;">{{ $travel['phone'] }}</td>
                </tr></table>
            </div>
            <div class="hdr-contacts">
                <table>
                    <tr>
                        @if (! empty($travel['email']) && $travel['email'] !== '-')
                            <td style="width:18px; padding-right:3px;"><img src="{{ $mailIcon }}" alt="" class="ico"></td>
                            <td style="width:45%;">{{ $travel['email'] }}</td>
                        @endif
                        <td style="width:18px; padding-right:3px;"><img src="{{ $pinIcon }}" alt="" class="ico"></td>
                        <td>{{ $travel['address'] }}</td>
                    </tr>
                </table>
            </div>
        @endif
    </header>

    {{-- FOOTER DEKORATIF (CUSTOM GAMBAR ATAU PITA GEOMETRIS OTOMATIS) --}}
    <footer>
        @if (! empty($travel['footer_abs_path']))
            <img src="{{ $travel['footer_abs_path'] }}" alt="Footer Kop" class="footer-custom">
        @else
            <img src="{{ $footerSvgUri }}" alt="" class="footer-bg">
            <div class="ftr-left">
                {{ $travel['website'] ?: $travel['name'] }}
            </div>
            <div class="ftr-right">
                {{ $travel['social'] ?: ($travel['tagline'] ?: $travel['phone']) }}
            </div>
        @endif
    </footer>

    @php
        $formattedDate = \Carbon\Carbon::parse($letterDate)->translatedFormat('d F Y');
        $depDate = $package->departure_date->translatedFormat('d F Y');
        $retDate = $package->return_date?->translatedFormat('d F Y');
    @endphp

    @foreach ($registrations as $reg)
        @php
            $p = $reg->pilgrim;
            $pp = $reg->passport ?? $p->activePassport;
            $wordCount = count(array_filter(preg_split('/\s+/', trim((string) $p->full_name))));
            $suggestedFullName = $pp?->passport_name ?: trim(implode(' ', array_filter([
                $p->full_name,
                $wordCount < 3 ? $p->father_name : null,
                $wordCount < 2 ? $p->grandfather_name : null,
            ])));
            $showNameAddition = ! empty($p->father_name) || ! empty($p->mother_name) || ! empty($p->grandfather_name);
        @endphp

        {{-- HALAMAN 1: SURAT PERMOHONAN REKOMENDASI KE KEMENTERIAN AGAMA --}}
        @php $nums = $letterNumbers[$reg->id] ?? ['kemenag' => '-', 'kanim' => '-', 'spjj' => '-']; @endphp
        <div class="page">
            <table class="meta-table">
                <tr><td style="width:14%;">Nomor</td><td style="width:2%;">:</td><td>{{ $nums['kemenag'] }}</td></tr>
                <tr><td>Lampiran</td><td>:</td><td>-</td></tr>
                <tr><td>Hal</td><td>:</td><td><strong>Permohonan Rekomendasi Pembuatan Paspor</strong></td></tr>
            </table>

            <div style="margin-bottom:12px;">
                Kepada Yth,<br>
                <strong>Kepala Kantor Kementerian Agama</strong><br>
                Cq. Kepala Seksi Urusan Haji &amp; Umrah<br>
                {{ $kemenagTarget }}<br>
                Di Tempat
            </div>

            <p><em>Assalamu'alaikum Wr. Wb.</em></p>
            <p style="text-align:justify;">
                Segala puji hanya bagi Allah SWT yang telah memberikan nikmat hingga saat ini. Shalawat serta salam semoga tercurah kepada junjungan kita Nabi Muhammad SAW beserta keluarga dan sahabatnya.
            </p>
            <p style="text-align:justify;">
                Sehubungan dengan adanya rencana perjalanan ibadah Umroh jemaah <strong>{{ $travel['name'] }}</strong>
                @if (! empty($travel['ppiu'])) dengan SK PPIU Nomor <strong>{{ $travel['ppiu'] }}</strong> @endif
                pada program <strong>{{ $package->name }}</strong> (rencana keberangkatan tanggal <strong>{{ $depDate }}</strong>@if ($retDate) dan kepulangan tanggal <strong>{{ $retDate }}</strong>@endif), bersama ini kami mengajukan permohonan rekomendasi pembuatan paspor untuk jemaah kami dengan identitas sebagai berikut:
            </p>

            <table class="bio-table">
                <tr><td class="bio-label">Nama</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($p->full_name) }}</strong></td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ strtoupper($p->birth_place ?? '-') }}, {{ $p->birth_date?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><td class="bio-label">NIK</td><td class="bio-sep">:</td><td>{{ $p->nik }}</td></tr>
                <tr><td class="bio-label">Alamat</td><td class="bio-sep">:</td><td>{{ strtoupper($p->address ?? '-') }}</td></tr>
            </table>

            <p style="text-align:justify;">
                Demikian Surat Permohonan ini kami buat. Atas bantuan dan kerjasamanya, kami ucapkan terima kasih.
            </p>
            <p><em>Wassalamu'alaikum Wr. Wb.</em></p>

            <table class="sign-wrap">
                <tr>
                    <td></td>
                    <td style="text-align:center;">
                        <div>{{ $travel['city'] ?: 'Indonesia' }}, {{ $formattedDate }}</div>
                        <div>Hormat kami,</div>
                        <div style="font-weight:bold;">{{ $travel['name'] }}</div>
                        <div style="height:52px;"></div>
                        <div style="font-weight:bold; text-decoration:underline;">{{ $travel['director_name'] ?: '_______________________' }}</div>
                        <div>{{ $travel['director_title'] ?: 'Direktur Utama' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- HALAMAN 2: SURAT PERMOHONAN PEMBUATAN PASPOR KE KANTOR IMIGRASI --}}
        <div class="page">
            <table class="meta-table">
                <tr><td style="width:14%;">Nomor</td><td style="width:2%;">:</td><td>{{ $nums['kanim'] }}</td></tr>
                <tr><td>Lampiran</td><td>:</td><td>-</td></tr>
                <tr><td>Perihal</td><td>:</td><td><strong>Permohonan Pembuatan Paspor</strong></td></tr>
            </table>

            <div style="margin-bottom:12px;">
                Kepada Yth,<br>
                <strong>{{ $office?->name ?? 'Kepala Kantor Imigrasi Setempat' }}</strong><br>
                @if (! empty($office?->address))
                    {{ $office->address }}<br>
                @endif
                Di Tempat
            </div>

            <p><em>Assalamu'alaikum Wr. Wb.</em></p>
            <p style="text-align:justify;">
                Sehubungan dengan adanya rencana perjalanan jemaah <strong>{{ $travel['name'] }}</strong>
                @if (! empty($travel['ppiu'])) dengan SK PPIU Nomor <strong>{{ $travel['ppiu'] }}</strong> @endif
                ke Arab Saudi untuk melaksanakan Ibadah Umroh yang Insya Allah akan dilaksanakan pada tanggal <strong>{{ $depDate }}</strong>@if ($retDate) dan kepulangan pada tanggal <strong>{{ $retDate }}</strong>@endif, maka dengan ini kami mengajukan Permohonan Pembuatan Paspor atas nama:
            </p>

            <table class="bio-table">
                <tr><td class="bio-label">Nama</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($p->full_name) }}</strong></td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ strtoupper($p->birth_place ?? '-') }}, {{ $p->birth_date?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><td class="bio-label">NIK</td><td class="bio-sep">:</td><td>{{ $p->nik }}</td></tr>
                <tr><td class="bio-label">Alamat</td><td class="bio-sep">:</td><td>{{ strtoupper($p->address ?? '-') }}</td></tr>
            </table>

            @if ($showNameAddition)
                <div style="margin-top:6px;">Penambahan nama sebagai berikut:</div>
                <table class="bio-table" style="margin-top:4px;">
                    <tr><td class="bio-label">Ibu</td><td class="bio-sep">:</td><td>{{ strtoupper($p->mother_name ?? '-') }}</td></tr>
                    <tr><td class="bio-label">Ayah</td><td class="bio-sep">:</td><td>{{ strtoupper($p->father_name ?? '-') }}</td></tr>
                    <tr><td class="bio-label">Kakek</td><td class="bio-sep">:</td><td>{{ strtoupper($p->grandfather_name ?? '-') }}</td></tr>
                    <tr><td class="bio-label">Sehingga menjadi</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($suggestedFullName) }}</strong></td></tr>
                </table>
            @endif

            <p style="text-align:justify;">
                Demikian Surat Permohonan ini kami buat. Atas bantuan dan kerjasamanya, kami ucapkan banyak terima kasih.
            </p>
            <p><em>Wassalamu'alaikum Wr. Wb.</em></p>

            <table class="sign-wrap">
                <tr>
                    <td></td>
                    <td style="text-align:center;">
                        <div>{{ $travel['city'] ?: 'Indonesia' }}, {{ $formattedDate }}</div>
                        <div>Hormat kami,</div>
                        <div style="font-weight:bold;">{{ $travel['name'] }}</div>
                        <div style="height:48px;"></div>
                        <div style="font-weight:bold; text-decoration:underline;">{{ $travel['director_name'] ?: '_______________________' }}</div>
                        <div>{{ $travel['director_title'] ?: 'Direktur Utama' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- HALAMAN 3: SURAT PERNYATAAN DAN JAMINAN (SPJJ) DARI PENYELENGGARA --}}
        <div class="page">
            <div class="basmalah">Bismillahirrahmanirrahim</div>
            <div class="doc-title">PERNYATAAN DAN JAMINAN</div>
            <div class="doc-no">{{ $nums['spjj'] }}</div>

            <p style="margin-bottom:4px;">Yang bertanda tangan di bawah ini:</p>
            <table class="bio-table">
                <tr><td class="bio-label">Nama</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($travel['director_name'] ?: '_______________________') }}</strong></td></tr>
                <tr><td class="bio-label">Jabatan</td><td class="bio-sep">:</td><td>{{ $travel['director_title'] ?: 'Direktur Utama' }} {{ $travel['name'] }}</td></tr>
                <tr><td class="bio-label">Alamat</td><td class="bio-sep">:</td><td>{{ $travel['address'] }}</td></tr>
                <tr><td class="bio-label">No. HP / Telp</td><td class="bio-sep">:</td><td>{{ $travel['phone'] }}</td></tr>
            </table>

            <p style="margin-bottom:4px; text-align:justify;">
                Yang selanjutnya menyatakan sebagai penjamin dan dengan hormat mengajukan permohonan Pembuatan Paspor atas nama yang bersangkutan di bawah ini:
            </p>
            <table class="bio-table">
                <tr><td class="bio-label">Nama</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($p->full_name) }}</strong></td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ strtoupper($p->birth_place ?? '-') }}, {{ $p->birth_date?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><td class="bio-label">NIK</td><td class="bio-sep">:</td><td>{{ $p->nik }}</td></tr>
                <tr><td class="bio-label">Alamat</td><td class="bio-sep">:</td><td>{{ strtoupper($p->address ?? '-') }}</td></tr>
            </table>

            <p style="margin-bottom:4px;">Dan sebagai penjamin yang bertanggung jawab terhadap:</p>
            <ol class="guarantee">
                <li>Menjamin bahwa calon jemaah yang kami urus tidak akan melakukan pelanggaran keimigrasian berupa penyalahgunaan izin tinggal yaitu berupa melebihi izin atau <em>overstay</em>, memalsukan atau membuat paspor palsu yang telah diberikan kepadanya, maupun bekerja secara ilegal.</li>
                <li>Menjamin dan bertanggung jawab terhadap keberangkatan dan kembalinya jemaah umroh ke Indonesia.</li>
                <li>Apabila di kemudian hari jemaah tersebut di atas berangkat umroh tidak melalui travel kami, maka kami tidak bertanggung jawab apabila terjadi hal-hal yang tidak diinginkan.</li>
            </ol>

            <p style="text-align:justify;">
                Demikian Surat Pernyataan dan Jaminan ini kami buat. Atas bantuan dan kerjasamanya, kami ucapkan banyak terima kasih.
            </p>
            <p><em>Wassalamu'alaikum Wr. Wb.</em></p>

            <table class="sign-wrap">
                <tr>
                    <td></td>
                    <td style="text-align:center;">
                        <div>{{ $travel['city'] ?: 'Indonesia' }}, {{ $formattedDate }}</div>
                        <div>Hormat kami,</div>
                        <div style="font-weight:bold;">{{ $travel['name'] }}</div>
                        <div style="height:48px;"></div>
                        <div style="font-weight:bold; text-decoration:underline;">{{ $travel['director_name'] ?: '_______________________' }}</div>
                        <div>{{ $travel['director_title'] ?: 'Direktur Utama' }}</div>
                    </td>
                </tr>
            </table>
        </div>
    @endforeach
</body>
</html>
