<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['title'] ?? 'Laporan' }}</title>
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; font-size: 11px; color: #0f172a; margin: 0; padding: 18px 24px; }
        .hdr { border-bottom: 2px solid #059669; padding-bottom: 10px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .hdr-left { display: flex; align-items: center; gap: 10px; }
        .hdr-logo { width: 42px; height: 42px; object-fit: contain; }
        .brand { font-size: 15px; font-weight: 700; color: #065f46; }
        .sub { font-size: 9.5px; color: #64748b; }
        .doc-title { font-size: 14px; font-weight: 700; text-align: right; color: #0f172a; }
        .period { font-size: 10px; color: #475569; text-align: right; margin-top: 2px; }
        .cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 14px; }
        .card { border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 12px; background: #f8fafc; }
        .card-lbl { font-size: 9px; text-transform: uppercase; color: #64748b; font-weight: 600; }
        .card-val { font-size: 14px; font-weight: 700; margin-top: 2px; font-family: ui-monospace, monospace; }
        h3 { font-size: 12px; margin: 14px 0 6px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 10px; }
        th { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; font-weight: 700; color: #334155; }
        td { border: 1px solid #cbd5e1; padding: 5px 8px; vertical-align: top; }
        .r { text-align: right; font-family: ui-monospace, monospace; }
        .c { text-align: center; }
        .green { color: #047857; font-weight: 700; }
        .red { color: #be123c; font-weight: 700; }
        .foot { margin-top: 18px; font-size: 9.5px; color: #64748b; display: flex; justify-content: space-between; }
    </style>
</head>
<body>
    <div class="hdr">
        <div class="hdr-left">
            @if (! empty($travel['logo_url']))
                <img src="{{ $travel['logo_url'] }}" alt="Logo" class="hdr-logo">
            @endif
            <div>
                <div class="brand">{{ $travel['name'] }}</div>
                <div class="sub">{{ $travel['address'] }} • Telp: {{ $travel['phone'] }}@if(!empty($travel['ppiu'])) • PPIU: {{ $travel['ppiu'] }}@endif</div>
            </div>
        </div>
        <div>
            <div class="doc-title">{{ $report['title'] }}</div>
            <div class="period">Periode: {{ $report['period_label'] ?? '-' }}</div>
        </div>
    </div>

    @if ($tab === 'cash-bank')
        <div class="cards">
            <div class="card"><div class="card-lbl">Total Kas Masuk</div><div class="card-val green">{{ $report['summary']['total_in_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Total Kas Keluar</div><div class="card-val red">{{ $report['summary']['total_out_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Total Saldo Kas &amp; Bank</div><div class="card-val">{{ $report['summary']['total_balance_fmt'] }}</div></div>
        </div>
        <h3>Saldo per Rekening Kas &amp; Bank</h3>
        <table>
            <thead><tr><th>Kode</th><th>Rekening</th><th class="r">Masuk (Periode)</th><th class="r">Keluar (Periode)</th><th class="r">Saldo Akhir</th></tr></thead>
            <tbody>
                @foreach ($report['balances'] as $b)
                    <tr><td>{{ $b['code'] }}</td><td>{{ $b['name'] }}</td><td class="r">{{ $b['debit_fmt'] }}</td><td class="r">{{ $b['credit_fmt'] }}</td><td class="r green">{{ $b['balance_fmt'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <h3>Rincian Mutasi Kas &amp; Bank</h3>
        <table>
            <thead><tr><th>Tanggal</th><th>No. Jurnal</th><th>Akun</th><th>Keterangan</th><th class="r">Masuk</th><th class="r">Keluar</th></tr></thead>
            <tbody>
                @forelse ($report['mutations'] as $m)
                    <tr><td>{{ $m['date'] }}</td><td>{{ $m['journal_no'] }}</td><td>{{ $m['coa_code'] }} {{ $m['coa_name'] }}</td><td>{{ $m['description'] }}</td><td class="r green">{{ $m['debit_fmt'] }}</td><td class="r red">{{ $m['credit_fmt'] }}</td></tr>
                @empty
                    <tr><td colspan="6" class="c">Tidak ada mutasi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'profit-loss')
        <div class="cards">
            <div class="card"><div class="card-lbl">Total Pendapatan (Jurnal)</div><div class="card-val green">{{ $report['company_summary']['total_revenue_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Total HPP &amp; Beban</div><div class="card-val red">{{ $report['company_summary']['total_expense_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Laba / Rugi Bersih</div><div class="card-val">{{ $report['company_summary']['net_profit_fmt'] }}</div></div>
        </div>
        <h3>Laba / Rugi per Paket</h3>
        <table>
            <thead><tr><th>Kode</th><th>Paket</th><th>Jenis</th><th>Berangkat</th><th class="c">Jemaah</th><th class="r">Tagihan</th><th class="r">HPP Barang</th><th class="r">Biaya Paket</th><th class="r">Estimasi Laba</th></tr></thead>
            <tbody>
                @forelse ($report['packages'] as $p)
                    <tr><td>{{ $p['code'] }}</td><td>{{ $p['name'] }}</td><td>{{ $p['type'] }}</td><td>{{ $p['departure_date'] }}</td><td class="c">{{ $p['pilgrim_count'] }}</td><td class="r">{{ $p['total_billed_fmt'] }}</td><td class="r">{{ $p['equipment_hpp_fmt'] }}</td><td class="r red">{{ $p['package_expenses_fmt'] }}</td><td class="r {{ $p['profit'] >= 0 ? 'green' : 'red' }}">{{ $p['profit_fmt'] }}</td></tr>
                @empty
                    <tr><td colspan="9" class="c">Belum ada data paket.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'receivables')
        <div class="cards">
            <div class="card"><div class="card-lbl">Total Piutang Jemaah</div><div class="card-val red">{{ $report['summary']['total_receivable_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Jemaah Belum Lunas</div><div class="card-val">{{ $report['summary']['receivable_count'] }} jemaah</div></div>
            <div class="card"><div class="card-lbl">Pembayaran Masuk (Periode)</div><div class="card-val green">{{ $report['summary']['total_payments_fmt'] }}</div></div>
        </div>
        <h3>Daftar Piutang / Sisa Tagihan Jemaah</h3>
        <table>
            <thead><tr><th>No. Reg</th><th>Nama Jemaah</th><th>No. HP</th><th>Paket</th><th class="r">Total Tagihan</th><th class="r">Sudah Bayar</th><th class="r">Sisa Kurangan</th></tr></thead>
            <tbody>
                @forelse ($report['receivables'] as $r)
                    <tr><td>{{ $r['registration_no'] }}</td><td>{{ $r['pilgrim_name'] }}</td><td>{{ $r['phone'] }}</td><td>{{ $r['package_name'] }}</td><td class="r">{{ $r['total_price_fmt'] }}</td><td class="r green">{{ $r['total_paid_fmt'] }}</td><td class="r red">{{ $r['remaining_balance_fmt'] }}</td></tr>
                @empty
                    <tr><td colspan="7" class="c">Semua tagihan lunas.</td></tr>
                @endforelse
            </tbody>
        </table>
        <h3>Rekap Kwitansi Pembayaran Masuk</h3>
        <table>
            <thead><tr><th>No. Kwitansi</th><th>Tanggal</th><th>Pembayar</th><th>Jenis</th><th>Kas / Bank</th><th class="r">Nominal</th></tr></thead>
            <tbody>
                @forelse ($report['payments'] as $pay)
                    <tr><td>{{ $pay['receipt_no'] }}</td><td>{{ $pay['date'] }}</td><td>{{ $pay['payer'] }}</td><td>{{ $pay['type_label'] }}</td><td>{{ $pay['method'] }}</td><td class="r green">{{ $pay['amount_fmt'] }}</td></tr>
                @empty
                    <tr><td colspan="6" class="c">Tidak ada pembayaran pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'savings')
        <div class="cards">
            <div class="card"><div class="card-lbl">Total Saldo Tabungan</div><div class="card-val">{{ $report['summary']['total_balance_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Setoran Masuk (Periode)</div><div class="card-val green">{{ $report['summary']['period_in_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Pemakaian (Periode)</div><div class="card-val red">{{ $report['summary']['period_out_fmt'] }}</div></div>
        </div>
        <h3>Daftar Saldo Tabungan Jemaah</h3>
        <table>
            <thead><tr><th>NIK</th><th>Nama Jemaah</th><th>No. HP</th><th class="r">Saldo Tabungan</th></tr></thead>
            <tbody>
                @forelse ($report['pilgrims'] as $sp)
                    <tr><td>{{ $sp['nik'] }}</td><td>{{ $sp['full_name'] }}</td><td>{{ $sp['phone'] }}</td><td class="r green">{{ $sp['savings_balance_fmt'] }}</td></tr>
                @empty
                    <tr><td colspan="4" class="c">Belum ada saldo tabungan aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'balance-ledger')
        <div class="cards">
            <div class="card"><div class="card-lbl">Total Aset</div><div class="card-val green">{{ $report['balance_sheet']['total_assets_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Total Kewajiban</div><div class="card-val">{{ $report['balance_sheet']['total_liabilities_fmt'] }}</div></div>
            <div class="card"><div class="card-lbl">Total Ekuitas + Laba Berjalan</div><div class="card-val">{{ $report['balance_sheet']['total_equity_fmt'] }}</div></div>
        </div>
        <h3>Buku Besar / Riwayat Jurnal</h3>
        <table>
            <thead><tr><th>Tanggal</th><th>No. Jurnal</th><th>Akun</th><th>Keterangan</th><th class="r">Debit</th><th class="r">Kredit</th></tr></thead>
            <tbody>
                @forelse ($report['ledger'] as $l)
                    <tr><td>{{ $l['date'] }}</td><td>{{ $l['journal_no'] }}</td><td>{{ $l['coa_code'] }} {{ $l['coa_name'] }}</td><td>{{ $l['description'] }}</td><td class="r">{{ $l['debit_fmt'] }}</td><td class="r">{{ $l['credit_fmt'] }}</td></tr>
                @empty
                    <tr><td colspan="6" class="c">Tidak ada jurnal pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'operations')
        <div class="cards">
            <div class="card"><div class="card-lbl">Total Paket</div><div class="card-val">{{ $report['summary']['package_count'] }} paket</div></div>
            <div class="card"><div class="card-lbl">Total Jemaah</div><div class="card-val">{{ $report['summary']['total_pilgrims'] }} jemaah</div></div>
            <div class="card"><div class="card-lbl">Paspor Perlu Perhatian</div><div class="card-val red">{{ $report['summary']['total_passport_issues'] }} jemaah</div></div>
        </div>
        <h3>Rekap Operasional &amp; Kesiapan Keberangkatan</h3>
        <table>
            <thead><tr><th>Kode</th><th>Nama Paket</th><th>Jenis</th><th>Berangkat</th><th class="c">Terisi / Kuota</th><th class="c">Dokumen Lengkap</th><th class="c">Paspor Masalah</th><th class="c">Belum Vaksin</th><th class="c">Barang Selesai</th></tr></thead>
            <tbody>
                @forelse ($report['packages'] as $op)
                    <tr><td>{{ $op['code'] }}</td><td>{{ $op['name'] }}</td><td>{{ $op['type'] }}</td><td>{{ $op['departure_date'] }}</td><td class="c">{{ $op['pilgrim_count'] }} / {{ $op['quota'] }}</td><td class="c green">{{ $op['docs_ready'] }}</td><td class="c red">{{ $op['passport_issues'] }}</td><td class="c">{{ $op['vaccine_pending'] }}</td><td class="c">{{ $op['equipment_done'] }}</td></tr>
                @empty
                    <tr><td colspan="9" class="c">Belum ada data paket.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="foot">
        <span>Dicetak dari HaramainOS • {{ $travel['name'] }}</span>
        <span>Tanggal cetak: {{ now()->format('d M Y H:i') }}</span>
    </div>
</body>
</html>

