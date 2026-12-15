<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Pengajuan Easy Passport — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 0; padding: 18px; }
        .header { border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 12px; }
        .brand { font-size: 14px; font-weight: bold; color: #065f46; }
        .sub { font-size: 9px; color: #475569; margin-top: 2px; }
        .title { font-size: 12px; font-weight: bold; text-align: center; margin: 10px 0 4px; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 9.5px; color: #475569; margin-bottom: 10px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #065f46; color: #fff; padding: 6px 5px; border: 1px solid #065f46; text-align: left; font-size: 8.5px; }
        table.data td { border: 1px solid #cbd5e1; padding: 5px; vertical-align: top; }
        .sign { width: 100%; margin-top: 22px; }
        .sign td { width: 50%; vertical-align: top; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">{{ $travel['name'] }}</div>
        <div class="sub">{{ $travel['address'] }} • Telp: {{ $travel['phone'] }}@if (! empty($travel['ppiu'])) • SK PPIU: {{ $travel['ppiu'] }}@endif</div>
    </div>

    <div class="title">Daftar Pemohon Layanan Kolektif Easy Passport</div>
    <div class="subtitle">
        Tujuan: <strong>{{ $office?->name ?? 'Kantor Imigrasi Setempat' }}</strong>
        @if ($office?->address) ({{ $office->address }}) @endif
        • Program: <strong>{{ $package->name }}</strong> (Berangkat {{ $package->departure_date->format('d M Y') }})
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%; text-align:center;">No</th>
                <th style="width:18%;">Nama Lengkap (KTP)</th>
                <th style="width:13%;">NIK</th>
                <th style="width:15%;">Tempat, Tgl Lahir</th>
                <th style="width:4%; text-align:center;">L/P</th>
                <th style="width:24%;">Alamat</th>
                <th style="width:11%;">No. HP</th>
                <th style="width:11%;">Jenis Permohonan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registrations as $idx => $reg)
                @php
                    $p = $reg->pilgrim;
                    $pp = $reg->passport ?? $p->activePassport;
                @endphp
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td><strong>{{ strtoupper($p->full_name) }}</strong></td>
                    <td>{{ $p->nik }}</td>
                    <td>{{ strtoupper($p->birth_place ?? '-') }}, {{ $p->birth_date?->format('d-m-Y') ?? '-' }}</td>
                    <td style="text-align:center;">{{ $p->gender }}</td>
                    <td>{{ $p->address ?? '-' }}</td>
                    <td>{{ $p->phone ?? '-' }}</td>
                    <td>{{ $pp ? 'Penggantian (' . $pp->passport_number . ')' : 'Paspor Baru' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center; padding:16px;">Belum ada jemaah dipilih untuk pengajuan Easy Passport.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign">
        <tr>
            <td></td>
            <td style="text-align:center;">
                <div>{{ $travel['city'] ?: 'Indonesia' }}, {{ \Carbon\Carbon::parse($letterDate)->translatedFormat('d F Y') }}</div>
                <div>Hormat kami, <strong>{{ $travel['name'] }}</strong></div>
                <div style="height:48px;"></div>
                <div><strong>{{ $travel['director_name'] ?: '_______________________' }}</strong></div>
                <div>{{ $travel['director_title'] ?: 'Direktur Utama' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>

