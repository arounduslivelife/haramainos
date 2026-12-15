<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Kuasa Pengambilan Paspor — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; margin: 0; padding: 0; line-height: 1.6; }
        .page { padding: 36px 42px; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .title { font-size: 15px; font-weight: bold; text-align: center; text-decoration: underline; margin-bottom: 22px; letter-spacing: 1px; }
        .bio-table { width: 100%; margin: 8px 0 14px 16px; }
        .bio-table td { vertical-align: top; padding: 3px 4px; }
        .bio-label { width: 26%; }
        .bio-sep { width: 3%; }
        .sign-table { width: 100%; margin-top: 32px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: top; }
        .materai { display: inline-block; border: 1px dashed #94a3b8; color: #94a3b8; font-size: 8px; padding: 8px 10px; margin: 12px 0; }
    </style>
</head>
<body>
    @php
        $formattedDate = \Carbon\Carbon::parse($letterDate)->translatedFormat('d F Y');
    @endphp

    @foreach ($registrations as $reg)
        @php $p = $reg->pilgrim; @endphp
        <div class="page">
            <div class="title">SURAT KUASA</div>

            <p>Yang bertanda tangan di bawah ini:</p>
            <table class="bio-table">
                <tr><td class="bio-label">Nama</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($p->full_name) }}</strong></td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ strtoupper($p->birth_place ?? '-') }}, {{ $p->birth_date?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><td class="bio-label">NIK</td><td class="bio-sep">:</td><td>{{ $p->nik }}</td></tr>
                <tr><td class="bio-label">Alamat</td><td class="bio-sep">:</td><td>{{ strtoupper($p->address ?? '-') }}</td></tr>
            </table>

            <p>Dengan ini memberikan kuasa untuk <strong>{{ $proxy['purpose'] }}</strong> kepada:</p>
            <table class="bio-table">
                <tr><td class="bio-label">Nama</td><td class="bio-sep">:</td><td><strong>{{ strtoupper($proxy['name'] ?: '_______________________') }}</strong></td></tr>
                <tr><td class="bio-label">Tempat, Tgl Lahir</td><td class="bio-sep">:</td><td>{{ strtoupper($proxy['birth'] ?: '_______________________') }}</td></tr>
                <tr><td class="bio-label">NIK</td><td class="bio-sep">:</td><td>{{ $proxy['nik'] ?: '_______________________' }}</td></tr>
                <tr><td class="bio-label">Alamat</td><td class="bio-sep">:</td><td>{{ strtoupper($proxy['address'] ?: '_______________________') }}</td></tr>
            </table>

            <p style="text-align:justify;">
                Demikian Surat Kuasa ini saya buat dengan sebenarnya tanpa ada paksaan dari pihak mana pun, agar dapat dipergunakan sebagaimana mestinya.
            </p>

            <div style="text-align:right; margin-top:20px;">
                {{ $travel['city'] ?: 'Indonesia' }}, {{ $formattedDate }}
            </div>

            <table class="sign-table">
                <tr>
                    <td>
                        <div>Penerima Kuasa,</div>
                        <div style="height:64px;"></div>
                        <div><strong>( {{ strtoupper($proxy['name'] ?: '_______________________') }} )</strong></div>
                    </td>
                    <td>
                        <div>Pemberi Kuasa,</div>
                        <div><span class="materai">Materai Rp 10.000</span></div>
                        <div><strong>( {{ strtoupper($p->full_name) }} )</strong></div>
                    </td>
                </tr>
            </table>
        </div>
    @endforeach
</body>
</html>

