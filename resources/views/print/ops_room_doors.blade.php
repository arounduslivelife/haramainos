<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penanda Pintu Kamar Hotel — {{ $package->code }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; margin: 0; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .door-card {
            border: 3px solid #065f46;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 14mm;
            page-break-inside: avoid;
            break-inside: avoid;
            min-height: 126mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .door-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .travel { font-size: 13px; font-weight: 800; color: #065f46; text-transform: uppercase; }
        .pkg { font-size: 10px; color: #475569; margin-top: 2px; }
        .room-badge {
            background: #065f46;
            color: #ffffff;
            border-radius: 8px;
            padding: 8px 16px;
            text-align: center;
            min-width: 110px;
        }
        .room-lbl { font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.6px; opacity: 0.9; }
        .room-num { font-size: 24px; font-weight: 800; line-height: 1.1; margin-top: 2px; }
        .room-type { font-size: 9px; text-transform: uppercase; margin-top: 2px; opacity: 0.95; }
        .occupants { list-style: none; padding: 0; margin: 0; flex: 1; }
        .occupants li {
            padding: 7px 10px;
            border-bottom: 1px dashed #cbd5e1;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .occupants li:last-child { border-bottom: none; }
        .occ-gender { font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #f1f5f9; color: #334155; }
        .door-foot {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1.5px solid #e2e8f0;
            font-size: 9.5px;
            color: #475569;
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }
        .empty { text-align: center; padding: 40px; color: #64748b; font-size: 12px; }
    </style>
</head>
<body>
    @forelse ($rooms as $roomNo => $members)
        @php
            $roomType = strtoupper((string) ($members->first()?->room_type ?? 'QUAD'));
        @endphp
        <div class="door-card">
            <div>
                <div class="door-top">
                    <div>
                        <div class="travel">{{ $travel['name'] }}</div>
                        <div class="pkg">{{ $package->name }} • Berangkat {{ $package->departure_date->translatedFormat('d F Y') }}</div>
                        @if ($package->hotel_makkah || $package->hotel_madinah)
                            <div class="pkg">
                                @if ($package->hotel_makkah) Makkah: <strong>{{ $package->hotel_makkah }}</strong> @endif
                                @if ($package->hotel_makkah && $package->hotel_madinah) &nbsp;|&nbsp; @endif
                                @if ($package->hotel_madinah) Madinah: <strong>{{ $package->hotel_madinah }}</strong> @endif
                            </div>
                        @endif
                    </div>
                    <div class="room-badge">
                        <div class="room-lbl">KAMAR</div>
                        <div class="room-num">{{ $roomNo }}</div>
                        <div class="room-type">{{ $roomType }} ({{ $members->count() }} Org)</div>
                    </div>
                </div>

                <ul class="occupants">
                    @foreach ($members as $idx => $reg)
                        @php
                            $p = $reg->pilgrim;
                            $pp = $reg->passport ?? $p->activePassport;
                        @endphp
                        <li>
                            <span>{{ $idx + 1 }}. {{ strtoupper($pp?->passport_name ?: $p->full_name) }}</span>
                            <span class="occ-gender">{{ $p->gender === 'P' ? 'WANITA' : 'PRIA' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="door-foot">
                <div>TL: <strong>{{ $package->tour_leader_phone ?: '-' }}</strong></div>
                <div>Muthawif: <strong>{{ $package->muthawif_phone ?: '-' }}</strong></div>
                <div>PIC: <strong>{{ $package->pic_phone ?: '-' }}</strong></div>
            </div>
        </div>
    @empty
        <div class="empty">
            Belum ada nomor kamar yang diatur pada paket ini. Silakan atur nomor kamar terlebih dahulu di tab <strong>Kamar &amp; Seat</strong>.
        </div>
    @endforelse
</body>
</html>
