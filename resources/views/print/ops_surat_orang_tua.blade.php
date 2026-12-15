<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pernyataan Orang Tua — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; margin: 0; padding: 0; line-height: 1.48; }
        .page { padding: 28px 40px; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .title { font-size: 13.5px; font-weight: bold; text-align: center; text-decoration: underline; margin-bottom: 14px; letter-spacing: 0.5px; text-transform: uppercase; }
        .bio-table { width: 100%; margin: 4px 0 10px 14px; }
        .bio-table td { vertical-align: top; padding: 2px 4px; }
        .bio-label { width: 28%; }
        .bio-sep { width: 3%; }
        ol { margin: 5px 0 10px; padding-left: 20px; }
        ol li { margin-bottom: 4px; text-align: justify; }
        .sign-table { width: 100%; margin-top: 20px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: top; }
        .materai { display: inline-block; border: 1px dashed #94a3b8; color: #94a3b8; font-size: 8px; padding: 8px 10px; margin: 8px 0; }
        .footnote { font-size: 8.5px; color: #475569; margin-top: 12px; font-style: italic; }
    </style>
</head>
<body>
    @php
        $formattedDate = \Carbon\Carbon::parse($letterDate)->translatedFormat('d F Y');
    @endphp

    @foreach ($registrations as $reg)
        @php
            $child = $reg->pilgrim;
            $pp = $reg->passport ?? $child->activePassport;
            $parent = $parentsByReg[$reg->id] ?? null;
            $parentName = $parent?->full_name ?: ($child->father_name ?: ($child->mother_name ?: '___________________________________'));
            $parentGender = $parent ? ($parent->gender === 'P' ? 'PEREMPUAN' : 'LAKI-LAKI') : ($child->father_name ? 'LAKI-LAKI' : 'Laki-laki / Perempuan *)');
            $parentTtl = $parent
                ? (strtoupper($parent->birth_place ?? '-') . ', ' . ($parent->birth_date?->format('d-m-Y') ?? '-'))
                : '___________________________________';
            $parentAddr = $parent?->address ?: ($child->address ?: '___________________________________');
            $parentOcc = $parent?->occupation ?: '___________________________________';
            $parentEdu = $parent?->education ?: '___________________________________';
            $parentNik = $parent?->nik ?: '___________________________________';
        @endphp
        <div class="page">
            <div class="title">SURAT PERNYATAAN ORANG TUA</div>

            <p style="margin-bottom:4px;">Yang bertanda tangan di bawah ini, saya selaku Bapak / Ibu / Wali *):</p>
            <table class="bio-table">
                <tr><td class="bio-label">Nama Lengkap</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($parentName) }}</strong></td></tr>
                <tr><td class="bio-label">Jenis Kelamin</td><td class="bio-sep">:</td><td>{{ $parentGender }}</td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ $parentTtl }}</td></tr>
                <tr><td class="bio-label">Nomor KTP (NIK)</td><td class="bio-sep">:</td><td>{{ $parentNik }}</td></tr>
                <tr><td class="bio-label">Pekerjaan</td><td class="bio-sep">:</td><td>{{ strtoupper($parentOcc) }}</td></tr>
                <tr><td class="bio-label">Pendidikan Terakhir</td><td class="bio-sep">:</td><td>{{ strtoupper($parentEdu) }}</td></tr>
                <tr><td class="bio-label">Alamat Sesuai KTP</td><td class="bio-sep">:</td><td>{{ strtoupper($parentAddr) }}</td></tr>
            </table>

            <p style="margin-bottom:4px; text-align:justify;">
                Dengan ini menyatakan bahwa semua persyaratan yang diajukan dalam rangka permohonan Paspor Republik Indonesia (RI) untuk dan atas nama anak kami:
            </p>
            <table class="bio-table">
                <tr><td class="bio-label">Nama Lengkap</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($child->full_name) }}</strong></td></tr>
                <tr><td class="bio-label">Jenis Kelamin</td><td class="bio-sep">:</td><td>{{ $child->gender === 'P' ? 'PEREMPUAN' : 'LAKI-LAKI' }}</td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ strtoupper($child->birth_place ?? '-') }}, {{ $child->birth_date?->format('d-m-Y') ?? '-' }} @if (! is_null($child->age)) ({{ $child->age }} tahun) @endif</td></tr>
                <tr><td class="bio-label">NIK / KIA Anak</td><td class="bio-sep">:</td><td>{{ $child->nik }}</td></tr>
                <tr><td class="bio-label">Pendidikan</td><td class="bio-sep">:</td><td>{{ strtoupper($child->education ?? '-') }}</td></tr>
                <tr><td class="bio-label">Alamat</td><td class="bio-sep">:</td><td>{{ strtoupper($child->address ?? '-') }}</td></tr>
            </table>

            <p style="text-align:justify; margin-bottom:4px;">
                Adalah benar, sah, dan tidak palsu atau dipalsukan. Bersamaan dengan surat ini, kami menyatakan <strong>tidak berkeberatan</strong> terhadap anak kami tersebut untuk diberikan Paspor RI dan bepergian ke luar negeri. Selain itu, kami menyatakan dengan sebenar-benarnya bahwa:
            </p>

            <ol>
                <li>Anak kami <strong>{{ $pp ? 'pernah (No. Paspor: ' . $pp->passport_number . ')' : 'belum pernah / pernah *)' }}</strong> memiliki Dokumen Perjalanan Republik Indonesia (Paspor).</li>
                <li>Keberangkatan anak kami ke luar negeri adalah dalam rangka: <strong>Ibadah Umroh</strong> ke Negara <strong>Arab Saudi</strong> bersama <strong>{{ $travel['name'] }}</strong> (rencana keberangkatan {{ $package->departure_date->translatedFormat('d F Y') }}).</li>
                <li>Segala bentuk biaya dan tanggung jawab keberangkatan serta kepulangan anak kami tersebut sepenuhnya menjadi tanggungan kami selaku orang tua / wali.</li>
            </ol>

            <p style="text-align:justify;">
                Demikian Surat Pernyataan ini dibuat dengan sebenarnya, dengan penuh kesadaran dan tanpa paksaan dalam bentuk atau cara apa pun serta dari pihak mana pun. Apabila di kemudian hari ternyata pernyataan ini tidak benar, kami bersedia dituntut sesuai ketentuan peraturan perundang-undangan yang berlaku.
            </p>

            <table class="sign-table">
                <tr>
                    <td></td>
                    <td>
                        <div>{{ $travel['city'] ?: 'Indonesia' }}, {{ $formattedDate }}</div>
                        <div>Yang Membuat Pernyataan (Orang Tua / Wali),</div>
                        <div><span class="materai">Materai Rp 10.000</span></div>
                        <div><strong>( {{ strtoupper($parentName) }} )</strong></div>
                    </td>
                </tr>
            </table>

            <div class="footnote">*) Coret yang tidak perlu. Lampirkan fotokopi KTP Orang Tua, Kartu Keluarga (KK), Akta Lahir Anak, dan Buku Nikah Orang Tua.</div>
        </div>
    @endforeach
</body>
</html>

