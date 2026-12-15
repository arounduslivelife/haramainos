<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rooming List — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 18px; }
        .header { border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 12px; }
        .brand { font-size: 15px; font-weight: bold; color: #065f46; }
        .meta { font-size: 9.5px; color: #475569; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #065f46; color: #fff; padding: 6px; text-align: left; border: 1px solid #065f46; font-size: 9px; }
        td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; }
        .room-row { background: #ecfdf5; font-weight: bold; color: #065f46; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">{{ $travel['name'] }} — ROOMING LIST HOTEL</div>
        <div class="meta">
            Paket: <strong>{{ $package->code }} — {{ $package->name }}</strong>
            | Berangkat: <strong>{{ $package->departure_date->format('d M Y') }}</strong>
            | Total: <strong>{{ $totalPilgrims }} Jemaah</strong>
        </div>
        <div class="meta">
            Hotel Makkah: <strong>{{ $package->hotel_makkah ?: '-' }}</strong>
            | Hotel Madinah: <strong>{{ $package->hotel_madinah ?: '-' }}</strong>
            | Tour Leader: <strong>{{ $package->tour_leader_name ?: '-' }} ({{ $package->tour_leader_phone ?: '-' }})</strong>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:12%;">No. Kamar</th>
                <th style="width:6%; text-align:center;">No</th>
                <th style="width:30%;">Nama Jemaah (Sesuai Paspor)</th>
                <th style="width:6%; text-align:center;">L/P</th>
                <th style="width:12%;">Tipe Kamar</th>
                <th style="width:16%;">No. Paspor</th>
                <th style="width:18%;">Keterangan / Mahrom</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse ($roomGroups as $roomNo => $members)
                <tr class="room-row">
                    <td colspan="7">KAMAR {{ $roomNo }} ({{ $members->count() }} Orang)</td>
                </tr>
                @foreach ($members as $reg)
                    @php
                        $p = $reg->pilgrim;
                        $pp = $reg->passport ?? $p->activePassport;
                    @endphp
                    <tr>
                        <td style="font-weight:bold;">{{ $roomNo }}</td>
                        <td style="text-align:center;">{{ $no++ }}</td>
                        <td><strong>{{ strtoupper($pp?->passport_name ?: $p->full_name) }}</strong></td>
                        <td style="text-align:center;">{{ $p->gender }}</td>
                        <td>{{ strtoupper($reg->room_type) }}</td>
                        <td>{{ $pp?->passport_number ?? '-' }}</td>
                        <td>
                            {{ $reg->mahrom_name ? ($reg->mahrom_relation . ' ' . $reg->mahrom_name) : ($reg->seat_relation ?? '-') }}
                            @if ($reg->needs_wheelchair) <strong>[KURSI RODA]</strong> @endif
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="7" style="text-align:center; padding:16px;">Belum ada data jemaah.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

