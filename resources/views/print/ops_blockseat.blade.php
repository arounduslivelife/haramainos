<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Block Seat Pesawat — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 18px; }
        .header { border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 12px; }
        .brand { font-size: 15px; font-weight: bold; color: #065f46; }
        .meta { font-size: 9.5px; color: #475569; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #0f172a; color: #fff; padding: 6px; text-align: left; border: 1px solid #0f172a; font-size: 9px; }
        td { border: 1px solid #cbd5e1; padding: 5px 6px; }
        tr:nth-child(even) { background: #f8fafc; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">{{ $travel['name'] }} — BLOCK SEAT PESAWAT &amp; ABSENSI</div>
        <div class="meta">
            Paket: <strong>{{ $package->code }} — {{ $package->name }}</strong>
            | Keberangkatan: <strong>{{ $package->departure_date->format('d M Y') }}</strong>
            | Total: <strong>{{ $registrations->count() }} Jemaah</strong>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:6%; text-align:center;">No</th>
                <th style="width:6%; text-align:center;">L/P</th>
                <th style="width:32%;">Nama Lengkap (Sesuai Paspor)</th>
                <th style="width:18%;">Hubungan / Keluarga</th>
                <th style="width:12%; text-align:center;">No. Seat</th>
                <th style="width:12%; text-align:center;">No. Kamar</th>
                <th style="width:14%; text-align:center;">Paraf / Absensi</th>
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
                    <td style="text-align:center; font-weight:bold;">{{ $p->gender }}</td>
                    <td>
                        <strong>{{ strtoupper($pp?->passport_name ?: $p->full_name) }}</strong>
                        @if ($reg->needs_wheelchair) <span style="color:#b45309; font-weight:bold;">[KURSI RODA]</span> @endif
                    </td>
                    <td>{{ $reg->seat_relation ?: ($reg->mahrom_relation ? strtoupper($reg->mahrom_relation) : 'SINGLE') }}</td>
                    <td style="text-align:center; font-weight:bold;">{{ $reg->seat_number ?: '-' }}</td>
                    <td style="text-align:center;">{{ $reg->room_number ?: '-' }}</td>
                    <td></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center; padding:16px;">Belum ada data jemaah.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

