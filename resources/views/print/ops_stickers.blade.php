<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Stiker Koper — {{ $package->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; margin: 0; padding: 14px; }
        table.grid { width: 100%; border-collapse: separate; border-spacing: 8px; }
        td.sticker {
            width: 50%;
            border: 2px solid #065f46;
            border-radius: 6px;
            padding: 8px 10px;
            vertical-align: top;
            background: #ffffff;
        }
        .top { border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; margin-bottom: 6px; }
        .travel { font-size: 10px; font-weight: bold; color: #065f46; }
        .pkg { font-size: 8px; color: #475569; }
        .room-box {
            float: right;
            background: #065f46;
            color: #ffffff;
            padding: 4px 10px;
            border-radius: 4px;
            text-align: center;
        }
        .room-lbl { font-size: 7px; text-transform: uppercase; letter-spacing: 0.5px; }
        .room-num { font-size: 16px; font-weight: bold; line-height: 1.1; }
        .name { font-size: 11px; font-weight: bold; color: #0f172a; margin-bottom: 3px; }
        .row { font-size: 8.5px; margin-bottom: 2px; color: #334155; }
        .contacts { margin-top: 5px; padding-top: 4px; border-top: 1px dashed #cbd5e1; font-size: 8px; color: #475569; }
    </style>
</head>
<body>
    @foreach ($registrations->chunk(2) as $pair)
        <table class="grid">
            <tr>
                @foreach ($pair as $reg)
                    @php
                        $p = $reg->pilgrim;
                        $pp = $reg->passport ?? $p->activePassport;
                        $luggageNo = $reg->luggage_number ?: ($reg->room_number ?: '-');
                    @endphp
                    <td class="sticker">
                        <div class="top">
                            <div class="room-box">
                                <div class="room-lbl">NO. KOPER / KAMAR</div>
                                <div class="room-num">{{ $luggageNo }}</div>
                            </div>
                            <div class="travel">{{ $travel['name'] }}</div>
                            <div class="pkg">{{ $package->name }} • {{ $package->departure_date->format('d M Y') }}</div>
                            <div style="clear:both;"></div>
                        </div>
                        <div class="name">{{ strtoupper($pp?->passport_name ?: $p->full_name) }}</div>
                        <div class="row">Paspor: <strong>{{ $pp?->passport_number ?? '-' }}</strong> @if ($reg->kemenhaj_id) | ID: <strong>{{ $reg->kemenhaj_id }}</strong> @endif</div>
                        <div class="row">Hotel Makkah: <strong>{{ $package->hotel_makkah ?: '-' }}</strong></div>
                        <div class="row">Hotel Madinah: <strong>{{ $package->hotel_madinah ?: '-' }}</strong></div>
                        <div class="contacts">
                            TL: {{ $package->tour_leader_phone ?: '-' }} | Muthawif: {{ $package->muthawif_phone ?: '-' }} | PIC: {{ $package->pic_phone ?: '-' }}
                        </div>
                    </td>
                @endforeach
                @if ($pair->count() === 1)
                    <td style="width:50%;"></td>
                @endif
            </tr>
        </table>
    @endforeach
</body>
</html>

