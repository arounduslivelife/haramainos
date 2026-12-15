<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Pilgrim;
use App\Models\PilgrimSavingLedger;
use App\Models\Registration;
use App\Models\Setting;
use App\Support\ChromePrint;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        $packages = Package::orderByDesc('departure_date')->get(['id', 'code', 'name', 'type', 'departure_date', 'status']);
        $cashBankParent = ChartOfAccount::where('code', '1100')->first();
        $cashBankCoas = $cashBankParent
            ? ChartOfAccount::where('parent_id', $cashBankParent->id)->orderBy('code')->get(['id', 'code', 'name'])
            : collect();
        $allCoas = ChartOfAccount::where('is_header', false)->orderBy('code')->get(['id', 'code', 'name', 'category']);
        $paymentMethods = PaymentMethod::orderBy('name')->get(['id', 'name']);

        $defaultStart = now()->startOfMonth()->format('Y-m-d');
        $defaultEnd = now()->format('Y-m-d');

        return view('reports.index', compact(
            'packages',
            'cashBankCoas',
            'allCoas',
            'paymentMethods',
            'defaultStart',
            'defaultEnd'
        ));
    }

    public function data(Request $request, string $tab): JsonResponse
    {
        return response()->json($this->buildReport($tab, $request));
    }

    public function print(Request $request, string $tab): Response
    {
        $payload = $this->buildReport($tab, $request);
        $travel = [
            'name' => Setting::getValue('travel_name', 'HaramainOS Travel'),
            'address' => Setting::getValue('travel_address', 'Indonesia'),
            'phone' => Setting::getValue('travel_phone', '-'),
            'email' => Setting::getValue('travel_email', '-'),
            'ppiu' => Setting::getValue('travel_ppiu', ''),
            'logo_url' => ChromePrint::storageAssetUrl(Setting::getValue('travel_logo_path', '')),
        ];

        $orientation = in_array($tab, ['profit-loss', 'operations', 'receivables'], true) ? 'landscape' : 'portrait';

        return ChromePrint::render(
            'print.report',
            [
                'tab' => $tab,
                'report' => $payload,
                'travel' => $travel,
            ],
            $payload['title'] ?? 'Laporan-HaramainOS',
            'A4',
            $orientation
        );
    }

    public function csv(Request $request, string $tab): StreamedResponse
    {
        $payload = $this->buildReport($tab, $request);
        $filename = 'Laporan-' . $tab . '-' . date('Ymd') . '.csv';

        return response()->streamDownload(function () use ($tab, $payload) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            switch ($tab) {
                case 'cash-bank':
                    fputcsv($handle, ['Tanggal', 'No. Jurnal', 'Kode Akun', 'Nama Akun', 'Keterangan', 'Masuk (Debit)', 'Keluar (Kredit)']);
                    foreach ($payload['mutations'] as $m) {
                        fputcsv($handle, [$m['date'], $m['journal_no'], $m['coa_code'], $m['coa_name'], $m['description'], $m['debit'], $m['credit']]);
                    }
                    break;
                case 'profit-loss':
                    fputcsv($handle, ['Kode', 'Nama Paket', 'Jenis', 'Berangkat', 'Jemaah', 'Total Tagihan', 'HPP Perlengkapan', 'Biaya Paket', 'Estimasi Laba']);
                    foreach ($payload['packages'] as $p) {
                        fputcsv($handle, [$p['code'], $p['name'], $p['type'], $p['departure_date'], $p['pilgrim_count'], $p['total_billed'], $p['equipment_hpp'], $p['package_expenses'], $p['profit']]);
                    }
                    break;
                case 'receivables':
                    fputcsv($handle, ['No. Registrasi', 'Nama Jemaah', 'No. HP', 'Paket', 'Total Tagihan', 'Sudah Dibayar', 'Sisa Tagihan']);
                    foreach ($payload['receivables'] as $r) {
                        fputcsv($handle, [$r['registration_no'], $r['pilgrim_name'], $r['phone'], $r['package_name'], $r['total_price'], $r['total_paid'], $r['remaining_balance']]);
                    }
                    break;
                case 'savings':
                    fputcsv($handle, ['NIK', 'Nama Jemaah', 'No. HP', 'Saldo Tabungan']);
                    foreach ($payload['pilgrims'] as $sp) {
                        fputcsv($handle, ["'{$sp['nik']}", $sp['full_name'], $sp['phone'], $sp['savings_balance']]);
                    }
                    break;
                case 'balance-ledger':
                    fputcsv($handle, ['Tanggal', 'No. Jurnal', 'Kode Akun', 'Nama Akun', 'Keterangan', 'Debit', 'Kredit']);
                    foreach ($payload['ledger'] as $l) {
                        fputcsv($handle, [$l['date'], $l['journal_no'], $l['coa_code'], $l['coa_name'], $l['description'], $l['debit'], $l['credit']]);
                    }
                    break;
                case 'operations':
                    fputcsv($handle, ['Kode', 'Nama Paket', 'Jenis', 'Berangkat', 'Terisi / Kuota', 'Dokumen Lengkap', 'Paspor Bermasalah', 'Belum Vaksin', 'Perlengkapan Selesai']);
                    foreach ($payload['packages'] as $op) {
                        fputcsv($handle, [$op['code'], $op['name'], $op['type'], $op['departure_date'], "{$op['pilgrim_count']}/{$op['quota']}", $op['docs_ready'], $op['passport_issues'], $op['vaccine_pending'], $op['equipment_done']]);
                    }
                    break;
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function buildReport(string $tab, Request $request): array
    {
        return match ($tab) {
            'cash-bank' => $this->reportCashBank($request),
            'profit-loss' => $this->reportProfitLoss($request),
            'receivables' => $this->reportReceivables($request),
            'savings' => $this->reportSavings($request),
            'balance-ledger' => $this->reportBalanceLedger($request),
            'operations' => $this->reportOperations($request),
            default => abort(404, 'Jenis laporan tidak ditemukan.'),
        };
    }

    protected function reportCashBank(Request $request): array
    {
        $start = $request->query('start_date');
        $end = $request->query('end_date');
        $coaId = $request->filled('coa_id') ? (int) $request->query('coa_id') : null;

        $cashBankParent = ChartOfAccount::where('code', '1100')->first();
        $cashBankCoas = $cashBankParent
            ? ChartOfAccount::where('parent_id', $cashBankParent->id)->orderBy('code')->get()
            : collect();
        $cashCoaIds = $cashBankCoas->pluck('id')->all();

        $balances = $cashBankCoas->map(function (ChartOfAccount $coa) use ($start, $end) {
            $q = JournalLine::where('coa_id', $coa->id)
                ->whereHas('journalEntry', function ($jq) use ($start, $end) {
                    if ($start) $jq->whereDate('entry_date', '>=', $start);
                    if ($end) $jq->whereDate('entry_date', '<=', $end);
                });
            $debit = (float) (clone $q)->sum('debit');
            $credit = (float) (clone $q)->sum('credit');

            // Total saldo kumulatif sepanjang waktu (sampai end_date jika ada)
            $allQ = JournalLine::where('coa_id', $coa->id)
                ->whereHas('journalEntry', function ($jq) use ($end) {
                    if ($end) $jq->whereDate('entry_date', '<=', $end);
                });
            $cumBalance = (float) (clone $allQ)->sum('debit') - (float) (clone $allQ)->sum('credit');

            return [
                'id' => $coa->id,
                'code' => $coa->code,
                'name' => $coa->name,
                'debit' => $debit,
                'debit_fmt' => Format::rupiah($debit),
                'credit' => $credit,
                'credit_fmt' => Format::rupiah($credit),
                'period_net' => $debit - $credit,
                'period_net_fmt' => Format::rupiah($debit - $credit),
                'balance' => $cumBalance,
                'balance_fmt' => Format::rupiah($cumBalance),
            ];
        })->values();

        $targetIds = $coaId ? [$coaId] : $cashCoaIds;
        $mutations = JournalLine::with(['coa', 'journalEntry'])
            ->whereIn('coa_id', $targetIds)
            ->whereHas('journalEntry', function ($jq) use ($start, $end) {
                if ($start) $jq->whereDate('entry_date', '>=', $start);
                if ($end) $jq->whereDate('entry_date', '<=', $end);
            })
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (JournalLine $line) => [
                'date' => $line->journalEntry?->entry_date?->format('d M Y') ?? '-',
                'journal_no' => $line->journalEntry?->journal_no ?? '-',
                'coa_code' => $line->coa?->code ?? '-',
                'coa_name' => $line->coa?->name ?? '-',
                'description' => $line->memo ?: ($line->journalEntry?->description ?? '-'),
                'debit' => (float) $line->debit,
                'debit_fmt' => (float) $line->debit > 0 ? Format::rupiah($line->debit) : '-',
                'credit' => (float) $line->credit,
                'credit_fmt' => (float) $line->credit > 0 ? Format::rupiah($line->credit) : '-',
            ])
            ->values();

        $totalIn = (float) $balances->sum('debit');
        $totalOut = (float) $balances->sum('credit');
        $totalBal = (float) $balances->sum('balance');

        return [
            'title' => 'Laporan Kas & Bank (Arus Kas)',
            'period_label' => $this->periodLabel($start, $end),
            'summary' => [
                'total_in' => $totalIn,
                'total_in_fmt' => Format::rupiah($totalIn),
                'total_out' => $totalOut,
                'total_out_fmt' => Format::rupiah($totalOut),
                'total_balance' => $totalBal,
                'total_balance_fmt' => Format::rupiah($totalBal),
            ],
            'balances' => $balances,
            'mutations' => $mutations,
        ];
    }

    protected function reportProfitLoss(Request $request): array
    {
        $start = $request->query('start_date');
        $end = $request->query('end_date');
        $packageId = $request->filled('package_id') ? (int) $request->query('package_id') : null;

        // 1. Laba/Rugi Per Paket
        $pkgQuery = Package::with(['registrations.equipments.equipmentItem', 'expenses'])->orderByDesc('departure_date');
        if ($packageId) {
            $pkgQuery->where('id', $packageId);
        }
        $packages = $pkgQuery->get()->map(function (Package $pkg) {
            $totalBilled = (float) $pkg->registrations->sum('total_price');
            $totalPaid = (float) $pkg->registrations->sum('total_paid');
            $totalEquipmentHpp = 0.0;
            foreach ($pkg->registrations as $reg) {
                foreach ($reg->equipments as $eq) {
                    if ($eq->ownership === 'company' && $eq->equipmentItem?->isStocked()) {
                        $totalEquipmentHpp += (float) $eq->unit_hpp * (int) $eq->qty_required;
                    }
                }
            }
            $totalPackageExpenses = (float) $pkg->expenses->sum('amount');
            $profit = $totalBilled - ($totalEquipmentHpp + $totalPackageExpenses);

            return [
                'id' => $pkg->id,
                'code' => $pkg->code,
                'name' => $pkg->name,
                'type' => strtoupper((string) ($pkg->type ?? 'UMROH')),
                'departure_date' => $pkg->departure_date?->format('d M Y') ?? '-',
                'status' => strtoupper((string) $pkg->status),
                'pilgrim_count' => $pkg->registrations->count(),
                'total_billed' => $totalBilled,
                'total_billed_fmt' => Format::rupiah($totalBilled),
                'total_paid' => $totalPaid,
                'total_paid_fmt' => Format::rupiah($totalPaid),
                'equipment_hpp' => $totalEquipmentHpp,
                'equipment_hpp_fmt' => Format::rupiah($totalEquipmentHpp),
                'package_expenses' => $totalPackageExpenses,
                'package_expenses_fmt' => Format::rupiah($totalPackageExpenses),
                'profit' => $profit,
                'profit_fmt' => Format::rupiah($profit),
            ];
        })->values();

        // 2. Laba/Rugi Perusahaan (berdasarkan Jurnal COA Pendapatan 4xxx & Beban 5xxx pada periode)
        $revCoas = ChartOfAccount::where('category', 'revenue')->where('is_header', false)->orderBy('code')->get();
        $expCoas = ChartOfAccount::where('category', 'expense')->where('is_header', false)->orderBy('code')->get();

        $sumCategory = function ($coas, bool $isCreditNormal) use ($start, $end) {
            return $coas->map(function (ChartOfAccount $c) use ($isCreditNormal, $start, $end) {
                $q = JournalLine::where('coa_id', $c->id)
                    ->whereHas('journalEntry', function ($jq) use ($start, $end) {
                        if ($start) $jq->whereDate('entry_date', '>=', $start);
                        if ($end) $jq->whereDate('entry_date', '<=', $end);
                    });
                $d = (float) (clone $q)->sum('debit');
                $k = (float) (clone $q)->sum('credit');
                $val = $isCreditNormal ? ($k - $d) : ($d - $k);

                return [
                    'code' => $c->code,
                    'name' => $c->name,
                    'amount' => $val,
                    'amount_fmt' => Format::rupiah($val),
                ];
            })->filter(fn ($row) => abs($row['amount']) > 0.001)->values();
        };

        $revenues = $sumCategory($revCoas, true);
        $expenses = $sumCategory($expCoas, false);
        $totalRev = (float) $revenues->sum('amount');
        $totalExp = (float) $expenses->sum('amount');
        $netProfit = $totalRev - $totalExp;

        return [
            'title' => 'Laporan Laba Rugi (Per Paket & Perusahaan)',
            'period_label' => $this->periodLabel($start, $end),
            'company_summary' => [
                'total_revenue' => $totalRev,
                'total_revenue_fmt' => Format::rupiah($totalRev),
                'total_expense' => $totalExp,
                'total_expense_fmt' => Format::rupiah($totalExp),
                'net_profit' => $netProfit,
                'net_profit_fmt' => Format::rupiah($netProfit),
            ],
            'revenues' => $revenues,
            'expenses' => $expenses,
            'packages' => $packages,
        ];
    }

    protected function reportReceivables(Request $request): array
    {
        $start = $request->query('start_date');
        $end = $request->query('end_date');
        $packageId = $request->filled('package_id') ? (int) $request->query('package_id') : null;
        $methodId = $request->filled('payment_method_id') ? (int) $request->query('payment_method_id') : null;

        $recQuery = Registration::with(['pilgrim', 'package'])
            ->where('status', 'active')
            ->where('remaining_balance', '>', 0);
        if ($packageId) {
            $recQuery->where('package_id', $packageId);
        }

        $receivables = $recQuery->orderByDesc('remaining_balance')->get()->map(function (Registration $reg) {
            $wa = Format::whatsappPhone($reg->pilgrim?->phone);
            $msg = "Assalamu'alaikum {$reg->pilgrim?->full_name}, pengingat sisa pembayaran paket {$reg->package?->name} ({$reg->registration_no}) sebesar " . Format::rupiah($reg->remaining_balance) . '. Terima kasih.';

            return [
                'id' => $reg->id,
                'registration_no' => $reg->registration_no,
                'pilgrim_name' => $reg->pilgrim?->full_name ?? '-',
                'phone' => $reg->pilgrim?->phone ?? '-',
                'package_name' => $reg->package?->name ?? '-',
                'total_price' => (float) $reg->total_price,
                'total_price_fmt' => Format::rupiah($reg->total_price),
                'total_paid' => (float) $reg->total_paid,
                'total_paid_fmt' => Format::rupiah($reg->total_paid),
                'remaining_balance' => (float) $reg->remaining_balance,
                'remaining_balance_fmt' => Format::rupiah($reg->remaining_balance),
                'detail_url' => route('registrations.show', $reg),
                'pay_url' => route('payments.create', ['registration_id' => $reg->id]),
                'wa_url' => $wa ? ('https://wa.me/' . $wa . '?text=' . rawurlencode($msg)) : null,
            ];
        })->values();

        // Rekap Pembayaran Masuk (Kwitansi) pada periode
        $payQuery = Payment::with(['paymentMethod', 'registration.pilgrim', 'items.pilgrim']);
        if ($start) $payQuery->whereDate('payment_date', '>=', $start);
        if ($end) $payQuery->whereDate('payment_date', '<=', $end);
        if ($methodId) $payQuery->where('payment_method_id', $methodId);

        $payments = $payQuery->latest('payment_date')->latest('id')->limit(100)->get()->map(fn (Payment $p) => [
            'receipt_no' => $p->receipt_no,
            'date' => $p->payment_date?->format('d M Y') ?? '-',
            'payer' => $p->payer_name ?: ($p->registration?->pilgrim?->full_name ?? '-'),
            'type_label' => Format::paymentTypeLabel($p->payment_type),
            'method' => $p->paymentMethod?->name ?? '-',
            'amount' => (float) $p->amount,
            'amount_fmt' => Format::rupiah($p->amount),
            'print_url' => route('print.payment', $p),
        ])->values();

        $totalReceivable = (float) $receivables->sum('remaining_balance');
        $totalPayments = (float) $payments->sum('amount');

        return [
            'title' => 'Laporan Piutang & Pembayaran Jemaah',
            'period_label' => $this->periodLabel($start, $end),
            'summary' => [
                'receivable_count' => $receivables->count(),
                'total_receivable' => $totalReceivable,
                'total_receivable_fmt' => Format::rupiah($totalReceivable),
                'payment_count' => $payments->count(),
                'total_payments' => $totalPayments,
                'total_payments_fmt' => Format::rupiah($totalPayments),
            ],
            'receivables' => $receivables,
            'payments' => $payments,
        ];
    }

    protected function reportSavings(Request $request): array
    {
        $start = $request->query('start_date');
        $end = $request->query('end_date');
        $search = trim((string) $request->query('search', ''));

        $pQuery = Pilgrim::with(['registrations' => fn ($q) => $q->where('status', 'active')->with('package')->latest()])
            ->where('savings_balance', '>', 0)
            ->orderByDesc('savings_balance');
        if ($search !== '') {
            $pQuery->where(fn ($q) => $q->where('full_name', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"));
        }

        $pilgrims = $pQuery->get()->map(function (Pilgrim $p) {
            $activeReg = $p->registrations->first();

            return [
                'id' => $p->id,
                'nik' => $p->nik,
                'full_name' => $p->full_name,
                'phone' => $p->phone ?? '-',
                'savings_balance' => (float) $p->savings_balance,
                'savings_balance_fmt' => Format::rupiah($p->savings_balance),
                'has_active_package' => (bool) $activeReg,
                'active_package_label' => $activeReg
                    ? (strtoupper((string) ($activeReg->package?->type ?? 'UMROH')) . ' • ' . ($activeReg->package?->name ?? '-'))
                    : null,
                'active_registration_url' => $activeReg ? route('registrations.show', $activeReg) : null,
                'profile_url' => route('pilgrims.show', $p),
                'register_url' => route('registrations.create', ['pilgrim_id' => $p->id]),
            ];
        })->values();

        $lQuery = PilgrimSavingLedger::with('pilgrim')->latest('created_at');
        if ($start) $lQuery->whereDate('created_at', '>=', $start);
        if ($end) $lQuery->whereDate('created_at', '<=', $end);
        if ($search !== '') {
            $lQuery->whereHas('pilgrim', fn ($q) => $q->where('full_name', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"));
        }

        $ledgers = $lQuery->limit(100)->get()->map(fn (PilgrimSavingLedger $l) => [
            'date' => $l->created_at?->format('d M Y') ?? '-',
            'pilgrim_name' => $l->pilgrim?->full_name ?? '-',
            'direction' => $l->direction,
            'direction_label' => $l->direction === 'credit' ? 'Setoran Masuk' : 'Pemakaian / Penarikan',
            'description' => $l->description ?? '-',
            'amount' => (float) $l->amount,
            'amount_fmt' => Format::rupiah($l->amount),
            'balance_after_fmt' => Format::rupiah($l->balance_after),
        ])->values();

        $totalBalance = (float) $pilgrims->sum('savings_balance');
        $totalIn = (float) $ledgers->where('direction', 'credit')->sum('amount');
        $totalOut = (float) $ledgers->where('direction', 'debit')->sum('amount');

        return [
            'title' => 'Laporan Tabungan Jemaah',
            'period_label' => $this->periodLabel($start, $end),
            'summary' => [
                'sav_pilgrims_count' => $pilgrims->count(),
                'total_balance' => $totalBalance,
                'total_balance_fmt' => Format::rupiah($totalBalance),
                'period_in_fmt' => Format::rupiah($totalIn),
                'period_out_fmt' => Format::rupiah($totalOut),
            ],
            'pilgrims' => $pilgrims,
            'ledgers' => $ledgers,
        ];
    }

    protected function reportBalanceLedger(Request $request): array
    {
        $start = $request->query('start_date');
        $end = $request->query('end_date');
        $coaId = $request->filled('coa_id') ? (int) $request->query('coa_id') : null;

        // 1. Neraca (s/d end_date)
        $buildGroup = function (string $category, bool $isDebitNormal) use ($end) {
            return ChartOfAccount::where('category', $category)
                ->where('is_header', false)
                ->orderBy('code')
                ->get()
                ->map(function (ChartOfAccount $c) use ($isDebitNormal, $end) {
                    $q = JournalLine::where('coa_id', $c->id)
                        ->whereHas('journalEntry', function ($jq) use ($end) {
                            if ($end) $jq->whereDate('entry_date', '<=', $end);
                        });
                    $d = (float) (clone $q)->sum('debit');
                    $k = (float) (clone $q)->sum('credit');
                    $bal = $isDebitNormal ? ($d - $k) : ($k - $d);

                    return [
                        'code' => $c->code,
                        'name' => $c->name,
                        'balance' => $bal,
                        'balance_fmt' => Format::rupiah($bal),
                    ];
                })->filter(fn ($r) => abs($r['balance']) > 0.001)->values();
        };

        $assets = $buildGroup('asset', true);
        $liabilities = $buildGroup('liability', false);
        $equities = $buildGroup('equity', false);

        // Laba periode berjalan (Pendapatan - Beban s/d end_date)
        $revSum = (float) JournalLine::whereHas('coa', fn ($q) => $q->where('category', 'revenue'))
            ->whereHas('journalEntry', fn ($jq) => $end ? $jq->whereDate('entry_date', '<=', $end) : $jq)
            ->selectRaw('COALESCE(SUM(credit - debit), 0) as total')->value('total');
        $expSum = (float) JournalLine::whereHas('coa', fn ($q) => $q->where('category', 'expense'))
            ->whereHas('journalEntry', fn ($jq) => $end ? $jq->whereDate('entry_date', '<=', $end) : $jq)
            ->selectRaw('COALESCE(SUM(debit - credit), 0) as total')->value('total');
        $currentEarnings = $revSum - $expSum;

        $totalAssets = (float) $assets->sum('balance');
        $totalLiabilities = (float) $liabilities->sum('balance');
        $totalEquity = (float) $equities->sum('balance') + $currentEarnings;

        // 2. Buku Besar / Riwayat Jurnal
        $lQuery = JournalLine::with(['coa', 'journalEntry'])
            ->whereHas('journalEntry', function ($jq) use ($start, $end) {
                if ($start) $jq->whereDate('entry_date', '>=', $start);
                if ($end) $jq->whereDate('entry_date', '<=', $end);
            });
        if ($coaId) {
            $lQuery->where('coa_id', $coaId);
        }

        $ledger = $lQuery->latest('id')->limit(120)->get()->map(fn (JournalLine $l) => [
            'date' => $l->journalEntry?->entry_date?->format('d M Y') ?? '-',
            'journal_no' => $l->journalEntry?->journal_no ?? '-',
            'coa_code' => $l->coa?->code ?? '-',
            'coa_name' => $l->coa?->name ?? '-',
            'description' => $l->memo ?: ($l->journalEntry?->description ?? '-'),
            'debit' => (float) $l->debit,
            'debit_fmt' => (float) $l->debit > 0 ? Format::rupiah($l->debit) : '-',
            'credit' => (float) $l->credit,
            'credit_fmt' => (float) $l->credit > 0 ? Format::rupiah($l->credit) : '-',
        ])->values();

        return [
            'title' => 'Laporan Neraca & Buku Besar',
            'period_label' => $this->periodLabel($start, $end),
            'balance_sheet' => [
                'assets' => $assets,
                'liabilities' => $liabilities,
                'equities' => $equities,
                'current_earnings' => $currentEarnings,
                'current_earnings_fmt' => Format::rupiah($currentEarnings),
                'total_assets' => $totalAssets,
                'total_assets_fmt' => Format::rupiah($totalAssets),
                'total_liabilities' => $totalLiabilities,
                'total_liabilities_fmt' => Format::rupiah($totalLiabilities),
                'total_equity' => $totalEquity,
                'total_equity_fmt' => Format::rupiah($totalEquity),
                'total_liab_equity_fmt' => Format::rupiah($totalLiabilities + $totalEquity),
            ],
            'ledger' => $ledger,
        ];
    }

    protected function reportOperations(Request $request): array
    {
        $packageId = $request->filled('package_id') ? (int) $request->query('package_id') : null;
        $status = trim((string) $request->query('status', ''));

        $q = Package::with([
            'registrations' => fn ($rq) => $rq->whereIn('status', ['active', 'departed'])
                ->with(['pilgrim.activePassport', 'passport', 'equipments.equipmentItem']),
        ])->orderByDesc('departure_date');

        if ($packageId) $q->where('id', $packageId);
        if ($status !== '') $q->where('status', $status);

        $packages = $q->get()->map(function (Package $pkg) {
            $docsReady = 0;
            $passportIssues = 0;
            $vaccinePending = 0;
            $equipmentDone = 0;

            foreach ($pkg->registrations as $reg) {
                $docItems = $reg->equipments->filter(fn ($e) => $e->equipmentItem?->isDocument());
                if ($docItems->isEmpty() || $docItems->every(fn ($d) => (bool) $d->is_submitted)) {
                    $docsReady++;
                }
                if ($reg->passportValidityStatus() !== 'valid') {
                    $passportIssues++;
                }
                if (($reg->pilgrim?->vaccine_status ?? 'belum') !== 'aktif') {
                    $vaccinePending++;
                }
                if ($reg->equipment_status === 'completed') {
                    $equipmentDone++;
                }
            }

            return [
                'id' => $pkg->id,
                'code' => $pkg->code,
                'name' => $pkg->name,
                'type' => strtoupper((string) ($pkg->type ?? 'UMROH')),
                'departure_date' => $pkg->departure_date?->format('d M Y') ?? '-',
                'status' => strtoupper((string) $pkg->status),
                'quota' => (int) $pkg->quota,
                'pilgrim_count' => $pkg->registrations->count(),
                'docs_ready' => $docsReady,
                'passport_issues' => $passportIssues,
                'vaccine_pending' => $vaccinePending,
                'equipment_done' => $equipmentDone,
                'manifest_print_url' => route('print.manifest.pdf', $pkg),
                'manifest_csv_url' => route('print.manifest.csv', $pkg),
                'operations_url' => route('operations.index', ['package_id' => $pkg->id]),
            ];
        })->values();

        return [
            'title' => 'Laporan Operasional & Manifest Paket',
            'period_label' => 'Dicetak ' . now()->format('d M Y H:i'),
            'summary' => [
                'package_count' => $packages->count(),
                'total_pilgrims' => (int) $packages->sum('pilgrim_count'),
                'total_passport_issues' => (int) $packages->sum('passport_issues'),
                'total_vaccine_pending' => (int) $packages->sum('vaccine_pending'),
            ],
            'packages' => $packages,
        ];
    }

    protected function periodLabel(?string $start, ?string $end): string
    {
        if ($start && $end) {
            return \Carbon\Carbon::parse($start)->format('d M Y') . ' s/d ' . \Carbon\Carbon::parse($end)->format('d M Y');
        }
        if ($start) {
            return 'Mulai ' . \Carbon\Carbon::parse($start)->format('d M Y');
        }
        if ($end) {
            return 'Sampai ' . \Carbon\Carbon::parse($end)->format('d M Y');
        }

        return 'Semua Periode';
    }
}
