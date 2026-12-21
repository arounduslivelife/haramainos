<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} — {{ $package->name }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #0f172a; margin: 0; padding: 0; }
        .header { text-align: center; border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 12px; }
        .travel { font-size: 12px; font-weight: 700; color: #065f46; text-transform: uppercase; }
        .title { font-size: 14px; font-weight: 700; text-transform: uppercase; margin-top: 3px; }
        .sub { font-size: 10px; color: #334155; margin-top: 2px; }
        table.wrap { width: 100%; border-collapse: collapse; }
        table.wrap > tbody > tr > td { width: 50%; vertical-align: top; padding: 0 5px; }
        table.wrap > tbody > tr > td:first-child { padding-left: 0; }
        table.wrap > tbody > tr > td:last-child { padding-right: 0; }
        table.att { width: 100%; border-collapse: collapse; }
        table.att th, table.att td { border: 1px solid #334155; padding: 5.5px 6px; font-size: 9.5px; }
        table.att th { background: #ecfdf5; color: #065f46; font-weight: 700; text-transform: uppercase; text-align: center; }
        .c-no { width: 28px; text-align: center; font-weight: 700; }
        .c-name { font-weight: 600; }
        .c-paraf { width: 72px; color: #94a3b8; font-size: 8.5px; }
        .paraf-odd { text-align: left; }
        .paraf-even { text-align: right; }
        .footer { margin-top: 14px; display: flex; justify-content: space-between; font-size: 9.5px; color: #475569; }
    </style>
</head>
<body>
    @php
        $total = $registrations->count();
        $half = (int) ceil($total / 2);
        $leftCol = $registrations->slice(0, $half)->values();
        $rightCol = $registrations->slice($half)->values();
    @endphp

    <div class="header">
        <div class="travel">{{ $travel['name'] }}</div>
        <div class="title">{{ $title }}</div>
        <div class="sub">
            GROUP: <strong>{{ strtoupper($package->name) }}</strong>
            • TANGGAL: <strong>{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('l, d F Y') }}</strong>
            • TOTAL: <strong>{{ $total }} JEMAAH</strong>
        </div>
    </div>

    <table class="wrap">
        <tbody>
            <tr>
                <td>
                    <table class="att">
                        <thead>
                            <tr>
                                <th class="c-no">NO</th>
                                <th>NAMA JEMAAH</th>
                                <th class="c-paraf">PARAF</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($leftCol as $i => $reg)
                                @php $num = $i + 1; @endphp
                                <tr>
                                    <td class="c-no">{{ $num }}</td>
                                    <td class="c-name">{{ strtoupper($reg->pilgrim->full_name) }}</td>
                                    <td class="c-paraf {{ $num % 2 === 1 ? 'paraf-odd' : 'paraf-even' }}">{{ $num }}.</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
                <td>
                    @if ($rightCol->isNotEmpty())
                        <table class="att">
                            <thead>
                                <tr>
                                    <th class="c-no">NO</th>
                                    <th>NAMA JEMAAH</th>
                                    <th class="c-paraf">PARAF</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rightCol as $i => $reg)
                                    @php $num = $half + $i + 1; @endphp
                                    <tr>
                                        <td class="c-no">{{ $num }}</td>
                                        <td class="c-name">{{ strtoupper($reg->pilgrim->full_name) }}</td>
                                        <td class="c-paraf {{ $num % 2 === 1 ? 'paraf-odd' : 'paraf-even' }}">{{ $num }}.</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <div>Dicetak dari HaramainOS — {{ now()->translatedFormat('d F Y H:i') }} WIB</div>
        <div>Hadir: ______ &nbsp;&nbsp; Tidak Hadir: ______</div>
    </div>
</body>
</html>
