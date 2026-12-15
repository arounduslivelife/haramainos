<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pernyataan Penambahan Nama — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111827; margin: 0; padding: 0; line-height: 1.52; }
        .page { padding: 34px 42px; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .title { font-size: 13.5px; font-weight: bold; text-align: center; text-decoration: underline; margin-bottom: 18px; letter-spacing: 0.5px; text-transform: uppercase; }
        .bio-table { width: 100%; margin: 6px 0 12px 16px; }
        .bio-table td { vertical-align: top; padding: 2.5px 4px; }
        .bio-label { width: 30%; }
        .bio-sep { width: 3%; }
        .highlight-box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px 14px; border-radius: 5px; margin: 10px 0 14px; }
        .sign-table { width: 100%; margin-top: 26px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: top; }
        .materai { display: inline-block; border: 1px dashed #94a3b8; color: #94a3b8; font-size: 8px; padding: 8px 10px; margin: 10px 0; }
    </style>
</head>
<body>
    @php
        $formattedDate = \Carbon\Carbon::parse($letterDate)->translatedFormat('d F Y');
    @endphp

    @foreach ($registrations as $reg)
        @php
            $p = $reg->pilgrim;
            $pp = $reg->passport ?? $p->activePassport;
            $binWord = $p->gender === 'P' ? 'BINTI' : 'BIN';
            $words = array_values(array_filter(preg_split('/\s+/', trim((string) $p->full_name))));
            $wordCount = count($words);
            $father = trim((string) ($p->father_name ?? ''));
            $grandfather = trim((string) ($p->grandfather_name ?? ''));

            // Susun nama 3 suku kata (versi Bin/Binti & versi Imigrasi tanpa kata hubung)
            if ($wordCount === 1) {
                $nasabDisplay = trim($p->full_name . ($father ? " {$binWord} {$father}" : '') . ($grandfather ? " BIN {$grandfather}" : ''));
                $passport3Words = $pp?->passport_name ?: trim(implode(' ', array_filter([$p->full_name, $father, $grandfather])));
            } elseif ($wordCount === 2) {
                $nasabDisplay = trim($p->full_name . ($father ? " {$binWord} {$father}" : ''));
                $passport3Words = $pp?->passport_name ?: trim(implode(' ', array_filter([$p->full_name, $father])));
            } else {
                $nasabDisplay = trim($p->full_name . ($father ? " {$binWord} {$father}" : ''));
                $passport3Words = $pp?->passport_name ?: $p->full_name;
            }
        @endphp
        <div class="page">
            <div class="title">SURAT PERNYATAAN PENAMBAHAN NAMA PADA PASPOR</div>

            <p>Yang bertanda tangan di bawah ini:</p>
            <table class="bio-table">
                <tr><td class="bio-label">Nama Lengkap (Sesuai KTP)</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($p->full_name) }}</strong></td></tr>
                <tr><td class="bio-label">NIK</td><td class="bio-sep">:</td><td>{{ $p->nik }}</td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ strtoupper($p->birth_place ?? '-') }}, {{ $p->birth_date?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><td class="bio-label">Jenis Kelamin</td><td class="bio-sep">:</td><td>{{ $p->gender === 'P' ? 'PEREMPUAN' : 'LAKI-LAKI' }}</td></tr>
                <tr><td class="bio-label">Pekerjaan</td><td class="bio-sep">:</td><td>{{ strtoupper($p->occupation ?? '-') }}</td></tr>
                <tr><td class="bio-label">No. HP / Telepon</td><td class="bio-sep">:</td><td>{{ $p->phone ?? '-' }}</td></tr>
                <tr><td class="bio-label">Alamat Sesuai KTP</td><td class="bio-sep">:</td><td>{{ strtoupper($p->address ?? '-') }}</td></tr>
                @if ($pp)
                    <tr><td class="bio-label">Nomor Paspor</td><td class="bio-sep">:</td><td><strong>{{ $pp->passport_number }}</strong></td></tr>
                @endif
            </table>

            <p style="text-align:justify;">
                Dengan ini menyatakan dengan sesungguhnya bahwa saya adalah <strong>anak kandung</strong> dari Bapak <strong>{{ strtoupper($father ?: '____________________') }}</strong>
                @if ($p->mother_name) dan Ibu <strong>{{ strtoupper($p->mother_name) }}</strong>@endif,
                serta <strong>cucu kandung</strong> dari Bapak <strong>{{ strtoupper($grandfather ?: '____________________') }}</strong>.
            </p>

            <p style="text-align:justify;">
                Sehubungan dengan rencana keberangkatan saya ke Negara Arab Saudi untuk menunaikan Ibadah Umroh bersama <strong>{{ $travel['name'] }}</strong> (rencana keberangkatan {{ $package->departure_date->translatedFormat('d F Y') }}), dan merujuk ketentuan perjalanan Umroh yang mensyaratkan nama pada paspor minimal <strong>3 (tiga) suku kata</strong>, maka dengan ini saya memohon penambahan nama pada paspor Republik Indonesia saya sebagai berikut:
            </p>

            <div class="highlight-box">
                <table style="width:100%; border-collapse:collapse;">
                    <tr>
                        <td style="width:32%; padding:2px 0;">Nama Semula (KTP)</td>
                        <td style="width:3%;">:</td>
                        <td><strong>{{ strtoupper($p->full_name) }}</strong></td>
                    </tr>
                    <tr>
                        <td style="padding:2px 0;">Nama Ayah / Kakek</td>
                        <td>:</td>
                        <td>{{ strtoupper($father ?: '-') }} / {{ strtoupper($grandfather ?: '-') }}</td>
                    </tr>
                    <tr>
                        <td style="padding:2px 0;">Keterangan Nasab ({{ $binWord }})</td>
                        <td>:</td>
                        <td><strong>{{ strtoupper($nasabDisplay) }}</strong></td>
                    </tr>
                    <tr>
                        <td style="padding:2px 0;">Dimohon Menjadi (3 Kata)</td>
                        <td>:</td>
                        <td><strong style="font-size:11.5px;">{{ strtoupper($passport3Words) }}</strong></td>
                    </tr>
                </table>
            </div>

            <p style="text-align:justify;">
                Demikian Surat Pernyataan ini saya buat dengan sebenarnya dalam keadaan sadar dan tanpa paksaan dari pihak mana pun. Apabila di kemudian hari ternyata pernyataan ini tidak benar, saya bersedia menerima segala konsekuensi sesuai ketentuan peraturan perundang-undangan yang berlaku.
            </p>

            <table class="sign-table">
                <tr>
                    <td></td>
                    <td>
                        <div>{{ $travel['city'] ?: 'Indonesia' }}, {{ $formattedDate }}</div>
                        <div>Yang Membuat Pernyataan,</div>
                        <div><span class="materai">Materai Rp 10.000</span></div>
                        <div><strong>( {{ strtoupper($p->full_name) }} )</strong></div>
                    </td>
                </tr>
            </table>
        </div>
    @endforeach
</body>
</html>

