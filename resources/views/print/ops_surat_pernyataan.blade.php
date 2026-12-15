<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pernyataan Pembuatan Paspor — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; margin: 0; padding: 0; line-height: 1.55; }
        .page { padding: 34px 42px; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .title { font-size: 14px; font-weight: bold; text-align: center; text-decoration: underline; margin-bottom: 18px; letter-spacing: 0.6px; text-transform: uppercase; }
        .bio-table { width: 100%; margin: 8px 0 14px 16px; }
        .bio-table td { vertical-align: top; padding: 3px 4px; }
        .bio-label { width: 28%; }
        .bio-sep { width: 3%; }
        ol { margin: 8px 0 14px; padding-left: 20px; }
        ol li { margin-bottom: 5px; text-align: justify; }
        .sign-table { width: 100%; margin-top: 28px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: top; }
        .materai { display: inline-block; border: 1px dashed #94a3b8; color: #94a3b8; font-size: 8px; padding: 8px 10px; margin: 10px 0; }
    </style>
</head>
<body>
    @php
        $formattedDate = \Carbon\Carbon::parse($letterDate)->translatedFormat('d F Y');
    @endphp

    @foreach ($registrations as $reg)
        @php $p = $reg->pilgrim; @endphp
        <div class="page">
            <div class="title">SURAT PERNYATAAN PEMBUATAN PASPOR</div>

            <p>Saya yang bertanda tangan di bawah ini:</p>
            <table class="bio-table">
                <tr><td class="bio-label">Nama Lengkap</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($p->full_name) }}</strong></td></tr>
                <tr><td class="bio-label">NIK</td><td class="bio-sep">:</td><td>{{ $p->nik }}</td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ strtoupper($p->birth_place ?? '-') }}, {{ $p->birth_date?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><td class="bio-label">Jenis Kelamin</td><td class="bio-sep">:</td><td>{{ $p->gender === 'P' ? 'PEREMPUAN' : 'LAKI-LAKI' }}</td></tr>
                <tr><td class="bio-label">Pekerjaan</td><td class="bio-sep">:</td><td>{{ strtoupper($p->occupation ?? '-') }}</td></tr>
                <tr><td class="bio-label">No. HP / WhatsApp</td><td class="bio-sep">:</td><td>{{ $p->phone ?? '-' }}</td></tr>
                <tr><td class="bio-label">Alamat</td><td class="bio-sep">:</td><td>{{ strtoupper($p->address ?? '-') }}</td></tr>
            </table>

            <p>Dengan ini menyatakan dengan sesungguhnya bahwa:</p>
            <ol>
                <li>Permohonan pembuatan/penggantian paspor Republik Indonesia ini adalah semata-mata untuk keperluan perjalanan ibadah Umroh bersama <strong>{{ $travel['name'] }}</strong> @if (! empty($travel['ppiu'])) (SK PPIU: {{ $travel['ppiu'] }}) @endif dengan rencana keberangkatan pada tanggal <strong>{{ $package->departure_date->translatedFormat('d F Y') }}</strong>.</li>
                <li>Seluruh data dan dokumen persyaratan yang saya lampirkan adalah benar, sah, dan dapat dipertanggungjawabkan secara hukum.</li>
                <li>Saya tidak akan menyalahgunakan paspor tersebut untuk bekerja secara non-prosedural di luar negeri maupun tujuan lain yang melanggar ketentuan peraturan perundang-undangan.</li>
                <li>Saya bersedia kembali ke Negara Kesatuan Republik Indonesia sesuai jadwal kepulangan rombongan yang telah ditetapkan.</li>
            </ol>

            <p style="text-align:justify;">
                Demikian Surat Pernyataan ini saya buat dalam keadaan sadar dan tanpa paksaan dari pihak mana pun untuk digunakan sebagai kelengkapan permohonan paspor di Kantor Imigrasi.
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

