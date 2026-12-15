<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manifest Keberangkatan — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 0; padding: 16px; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 12px; }
        .brand { font-size: 15px; font-weight: bold; color: #065f46; }
        .meta { font-size: 10px; color: #475569; margin-top: 3px; }
        table.manifest { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.manifest th { background: #065f46; color: #ffffff; border: 1px solid #065f46; padding: 6px 5px; text-align: left; font-size: 9px; }
        table.manifest td { border: 1px solid #cbd5e1; padding: 5px; vertical-align: top; }
        table.manifest tr:nth-child(even) { background: #f8fafc; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                @if (! empty($travel['logo_abs_path']))
                    <td style="width:44px; vertical-align:middle;">
                        <img src="{{ $travel['logo_abs_path'] }}" alt="Logo" style="width:36px; height:36px; object-fit:contain;">
                    </td>
                @endif
                <td style="vertical-align:middle;">
                    <div class="brand">{{ $travel['name'] }} — MANIFEST KEBERANGKATAN</div>
                    <div class="meta">
                        Paket: <strong>{{ $package->code }} — {{ $package->name }}</strong>
                        | Berangkat: <strong>{{ $package->departure_date->format('d M Y') }}</strong>
                        | Total Jemaah: <strong>{{ $registrations->count() }} orang</strong>
                        @if (! empty($travel['ppiu']))| Izin PPIU: <strong>{{ $travel['ppiu'] }}</strong>@endif
                        | Dicetak: {{ now()->format('d/m/Y H:i') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="manifest">
        <thead>
            <tr>
                <th style="width:4%; text-align:center;">No</th>
                <th style="width:17%;">Nama Lengkap</th>
                <th style="width:12%;">NIK</th>
                <th style="width:12%;">No. KK</th>
                <th style="width:4%; text-align:center;">JK</th>
                <th style="width:13%;">TTL</th>
                <th style="width:11%;">No. Paspor</th>
                <th style="width:8%;">Exp. Paspor</th>
                <th style="width:8%;">Kamar</th>
                <th style="width:11%;">No. HP</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registrations as $idx => $reg)
                @php $p = $reg->pilgrim; @endphp
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $p->full_name }}</strong>
                        @if ($reg->needs_wheelchair)
                            <div style="font-size:8px; color:#b45309; font-weight:bold;">[KURSI RODA]</div>
                        @endif
                    </td>
                    <td>{{ $p->nik }}</td>
                    <td>{{ $p->no_kk ?? '-' }}</td>
                    <td style="text-align:center;">{{ $p->gender }}</td>
                    <td>{{ $p->birth_place ?? '-' }}, {{ $p->birth_date?->format('d/m/Y') ?? '-' }}</td>
                    <td><strong>{{ $reg->passport?->passport_number ?? '-' }}</strong></td>
                    <td>{{ $reg->passport?->expiry_date?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ strtoupper($reg->room_type) }}</td>
                    <td>{{ $p->phone ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align:center; padding:16px;">Belum ada jemaah terdaftar pada paket ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

