<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $docTitle }} — {{ $payment->receipt_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; margin: 0; padding: 18px; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 12px; }
        .header table { width: 100%; }
        .brand { font-size: 15px; font-weight: bold; color: #065f46; }
        .sub { font-size: 8.5px; color: #64748b; margin-top: 2px; }
        .title-box { text-align: right; }
        .doc-title { font-size: 12.5px; font-weight: bold; color: #0f172a; }
        .receipt-no { font-size: 11px; font-weight: bold; color: #059669; margin-top: 2px; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .info-table td { padding: 4px 5px; vertical-align: top; }
        .label { width: 22%; color: #64748b; }
        .val { font-weight: bold; color: #0f172a; }
        .amount-box { background: #ecfdf5; border: 1px solid #a7f3d0; padding: 10px 14px; border-radius: 6px; margin-bottom: 12px; }
        .amount-label { font-size: 9px; color: #065f46; text-transform: uppercase; font-weight: bold; }
        .amount-value { font-size: 18px; font-weight: bold; color: #064e3b; margin-top: 2px; }
        .detail { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 9.5px; }
        .detail th { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        .detail td { border: 1px solid #cbd5e1; padding: 5px 7px; vertical-align: top; }
        .footer { width: 100%; margin-top: 12px; }
        .footer td { width: 50%; text-align: center; vertical-align: bottom; font-size: 9.5px; }
        .sign-space { height: 42px; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                @if (! empty($travel['logo_abs_path']))
                    <td style="width:46px; vertical-align:middle; padding-right:8px;">
                        <img src="{{ $travel['logo_abs_path'] }}" alt="Logo" style="width:40px; height:40px; object-fit:contain;">
                    </td>
                @endif
                <td>
                    <div class="brand">{{ $travel['name'] }}</div>
                    <div class="sub">{{ $travel['address'] }} • Telp: {{ $travel['phone'] }} • {{ $travel['email'] }}@if (! empty($travel['ppiu'])) • Izin PPIU: {{ $travel['ppiu'] }}@endif</div>
                </td>
                <td class="title-box">
                    <div class="doc-title">{{ $docTitle }}</div>
                    <div class="receipt-no">{{ $payment->receipt_no }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">Sudah Diterima Dari</td>
            <td class="val">: {{ $payerLabel }}</td>
            <td class="label">Tanggal</td>
            <td class="val">: {{ $payment->payment_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="label">Metode Pembayaran</td>
            <td class="val">: {{ $payment->paymentMethod?->name ?? '-' }}</td>
            <td class="label">Jenis Pembayaran</td>
            <td class="val">: {{ \App\Support\Format::paymentTypeLabel($payment->payment_type) }}</td>
        </tr>
        @if ($payment->notes)
            <tr>
                <td class="label">Catatan</td>
                <td class="val" colspan="3">: {{ $payment->notes }}</td>
            </tr>
        @endif
    </table>

    <div class="amount-box">
        <div class="amount-label">Total Uang Diterima</div>
        <div class="amount-value">{{ \App\Support\Format::rupiah($payment->amount) }}</div>
        <div style="font-size:9px; color:#065f46; font-style:italic; margin-top:3px;">
            Terbilang: <strong># {{ \App\Support\Format::terbilang($payment->amount) }} #</strong>
        </div>
    </div>

    @if ($payment->items->isNotEmpty())
        <table class="detail">
            <thead>
                <tr>
                    <th style="width:6%; text-align:center;">No</th>
                    <th style="width:28%;">Nama Jemaah</th>
                    <th style="width:32%;">Tujuan / Alokasi</th>
                    <th style="width:17%; text-align:right;">Nominal</th>
                    <th style="width:17%; text-align:right;">Sisa / Saldo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payment->items as $idx => $it)
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}</td>
                        <td><strong>{{ $it->pilgrim?->full_name }}</strong><br><span style="font-size:8px; color:#64748b;">NIK: {{ $it->pilgrim?->nik }}</span></td>
                        <td>
                            @if ($it->allocation_type === 'savings')
                                <strong>Tabungan Umroh Jemaah</strong><br><span style="font-size:8px; color:#64748b;">Belum Pilih Paket</span>
                            @else
                                <strong>{{ $it->registration?->package?->name ?? 'Paket' }}</strong><br><span style="font-size:8px; color:#64748b;">No. Reg: {{ $it->registration?->registration_no }}</span>
                            @endif
                        </td>
                        <td style="text-align:right; font-weight:bold;">{{ \App\Support\Format::rupiah($it->amount) }}</td>
                        <td style="text-align:right;">
                            @if ($it->allocation_type === 'savings')
                                Saldo: <strong>{{ \App\Support\Format::rupiah($it->pilgrim?->savings_balance ?? 0) }}</strong>
                            @else
                                Sisa: <strong>{{ \App\Support\Format::rupiah($it->registration?->remaining_balance ?? 0) }}</strong>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($payment->registration)
        <table class="detail">
            <thead>
                <tr>
                    <th>Jemaah &amp; Paket</th>
                    <th style="text-align:right;">Total Tagihan</th>
                    <th style="text-align:right;">Total Terbayar</th>
                    <th style="text-align:right;">Sisa Tagihan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>{{ $payment->registration->pilgrim->full_name }}</strong> — {{ $payment->registration->package->name }}</td>
                    <td style="text-align:right;">{{ \App\Support\Format::rupiah($payment->registration->total_price) }}</td>
                    <td style="text-align:right;">{{ \App\Support\Format::rupiah($payment->registration->total_paid) }}</td>
                    <td style="text-align:right; font-weight:bold;">{{ \App\Support\Format::rupiah($payment->registration->remaining_balance) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <table class="footer">
        <tr>
            <td>
                <div>Penyetor / Pembayar,</div>
                <div class="sign-space"></div>
                <div><strong>( {{ $payerLabel }} )</strong></div>
            </td>
            <td>
                <div>Diterima Oleh,</div>
                <div class="sign-space"></div>
                <div><strong>( {{ $payment->receiver?->name ?? 'Admin' }} )</strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
