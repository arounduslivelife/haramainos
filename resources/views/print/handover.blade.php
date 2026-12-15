<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Serah Terima — {{ $handover->handover_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 24px; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { font-size: 17px; font-weight: bold; color: #065f46; }
        .sub { font-size: 9px; color: #64748b; }
        .title { font-size: 14px; font-weight: bold; text-align: center; margin: 14px 0 6px; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 11px; color: #059669; font-weight: bold; margin-bottom: 16px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 4px 6px; }
        .items { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .items th { background: #ecfdf5; color: #065f46; border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; }
        .items td { border: 1px solid #cbd5e1; padding: 7px 8px; }
        .photo-wrap { text-align: center; border: 1px solid #cbd5e1; padding: 12px; border-radius: 6px; margin-bottom: 18px; }
        .photo-wrap img { max-width: 100%; max-height: 290px; }
        .footer { width: 100%; margin-top: 20px; }
        .footer td { width: 50%; text-align: center; font-size: 10px; }
        .sign-space { height: 55px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                @if (! empty($travel['logo_abs_path']))
                    <td style="width:48px; vertical-align:middle;">
                        <img src="{{ $travel['logo_abs_path'] }}" alt="Logo" style="width:40px; height:40px; object-fit:contain;">
                    </td>
                @endif
                <td style="vertical-align:middle;">
                    <div class="brand">{{ $travel['name'] }}</div>
                    <div class="sub">{{ $travel['address'] }} • Telp: {{ $travel['phone'] }}@if (! empty($travel['ppiu'])) • Izin PPIU: {{ $travel['ppiu'] }}@endif</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="title">Bukti Serah Terima Perlengkapan Jemaah</div>
    <div class="subtitle">No. Tiket: {{ $handover->handover_no }}</div>

    <table class="meta">
        <tr>
            <td style="width:22%; color:#64748b;">Nama Jemaah</td>
            <td style="width:33%;"><strong>: {{ $handover->registration->pilgrim->full_name }}</strong></td>
            <td style="width:20%; color:#64748b;">Tanggal &amp; Jam</td>
            <td><strong>: {{ $handover->handover_date->format('d/m/Y H:i') }}</strong></td>
        </tr>
        <tr>
            <td style="color:#64748b;">NIK / No. Reg</td>
            <td>: {{ $handover->registration->pilgrim->nik }} / {{ $handover->registration->registration_no }}</td>
            <td style="color:#64748b;">Penerima</td>
            <td>: {{ $handover->receiver_name }}</td>
        </tr>
        <tr>
            <td style="color:#64748b;">Paket</td>
            <td>: {{ $handover->registration->package->name }}</td>
            <td style="color:#64748b;">Petugas</td>
            <td>: {{ $handover->officer?->name ?? '-' }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:8%; text-align:center;">No</th>
                <th style="width:20%;">Kode</th>
                <th>Nama Perlengkapan</th>
                <th style="width:18%; text-align:center;">Jumlah Diambil</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($handover->items as $idx => $item)
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td>{{ $item->equipmentItem->code }}</td>
                    <td><strong>{{ $item->equipmentItem->name }}</strong></td>
                    <td style="text-align:center;"><strong>{{ $item->qty }} pcs</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($handover->notes)
        <p style="font-size:10px; color:#475569; margin-bottom:14px;"><strong>Catatan:</strong> {{ $handover->notes }}</p>
    @endif

    @if ($photoDataUri)
        <div class="photo-wrap">
            <div style="font-size:10px; font-weight:bold; color:#475569; margin-bottom:8px;">FOTO BUKTI PENYERAHAN</div>
            <img src="{{ $photoDataUri }}" alt="Bukti Foto Serah Terima">
        </div>
    @endif

    <table class="footer">
        <tr>
            <td>
                Yang Menerima
                <div class="sign-space"></div>
                ( {{ $handover->receiver_name }} )
            </td>
            <td>
                Petugas Menyerahkan
                <div class="sign-space"></div>
                ( {{ $handover->officer?->name ?? 'Admin' }} )
            </td>
        </tr>
    </table>
</body>
</html>

