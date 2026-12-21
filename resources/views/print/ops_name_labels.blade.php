<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Nama Koper &amp; Cover Paspor — {{ $package->code }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; margin: 0; padding: 0; }
        .top-info { text-align: center; margin-bottom: 10px; font-size: 10px; color: #475569; border-bottom: 1px dashed #cbd5e1; padding-bottom: 6px; }
        .top-info strong { color: #065f46; }
        table.labels { width: 100%; border-collapse: separate; border-spacing: 6px; }
        td.cell {
            width: 33.33%;
            border: 1.5px dashed #64748b;
            border-radius: 6px;
            padding: 10px 8px;
            text-align: center;
            vertical-align: middle;
            height: 68px;
            background: #ffffff;
        }
        .travel { font-size: 7.5px; font-weight: 700; color: #065f46; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 3px; }
        .pname { font-size: 11px; font-weight: 800; color: #0f172a; line-height: 1.25; text-transform: uppercase; }
        .meta { font-size: 8px; color: #475569; margin-top: 4px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="top-info">
        <strong>LABEL NAMA KOPER &amp; COVER PASPOR</strong> — {{ $travel['name'] }} • {{ $package->name }} ({{ $registrations->count() }} Jemaah) • Potong sesuai garis putus-putus
    </div>

    <table class="labels">
        @foreach ($registrations->chunk(3) as $row)
            <tr>
                @foreach ($row as $reg)
                    @php
                        $p = $reg->pilgrim;
                        $pp = $reg->passport ?? $p->activePassport;
                        $displayName = $pp?->passport_name ?: $p->full_name;
                        $luggageNo = $reg->luggage_number ?: $reg->room_number;
                    @endphp
                    <td class="cell">
                        <div class="travel">{{ $travel['name'] }}</div>
                        <div class="pname">{{ $displayName }}</div>
                        <div class="meta">
                            {{ $package->code }}
                            @if ($luggageNo) • Koper/Kamar: {{ $luggageNo }} @endif
                        </div>
                    </td>
                @endforeach
                @for ($fill = $row->count(); $fill < 3; $fill++)
                    <td style="width: 33.33%;"></td>
                @endfor
            </tr>
        @endforeach
    </table>
</body>
</html>
