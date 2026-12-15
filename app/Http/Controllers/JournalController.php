<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Services\ActivityLogger;
use App\Services\JournalService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function index(Request $request): View
    {
        $query = JournalEntry::with(['lines.coa', 'creator'])
            ->latest('entry_date')
            ->latest('id');

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('journal_no', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%");
            });
        }

        if ($request->filled('source')) {
            if ($request->string('source')->toString() === 'manual') {
                $query->whereNull('reference_type');
            } elseif ($request->string('source')->toString() === 'auto') {
                $query->whereNotNull('reference_type');
            }
        }

        $journals = $query->paginate(20)->withQueryString();

        return view('journals.index', compact('journals'));
    }

    public function create(Request $request): View
    {
        $tab = $request->string('tab', 'general_expense')->toString();
        if (! in_array($tab, ['general_expense', 'opening_balance', 'transfer', 'manual'], true)) {
            $tab = 'general_expense';
        }

        $paymentMethods = PaymentMethod::with('coa')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $operationalExpenseCoas = ChartOfAccount::where('category', 'expense')
            ->where('is_header', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $allPostableCoas = ChartOfAccount::where('is_header', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('journals.create', compact(
            'tab',
            'paymentMethods',
            'operationalExpenseCoas',
            'allPostableCoas'
        ));
    }

    public function storeGeneralExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'expense_coa_id' => ['required', 'exists:chart_of_accounts,id'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'amount' => ['required', 'string'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $amount = Format::parseRupiah($validated['amount']);
        if ($amount <= 0) {
            return back()->withInput()->with('error', 'Nominal biaya harus lebih dari Rp 0.');
        }

        $expenseCoa = ChartOfAccount::findOrFail($validated['expense_coa_id']);
        $paymentMethod = PaymentMethod::with('coa')->findOrFail($validated['payment_method_id']);

        $entry = JournalService::record(
            entryDate: $validated['entry_date'],
            description: $validated['description'],
            lines: [
                [
                    'coa_id' => $expenseCoa->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'memo' => $validated['description'],
                ],
                [
                    'coa_id' => $paymentMethod->coa_id,
                    'debit' => 0,
                    'credit' => $amount,
                    'memo' => "Kas keluar via {$paymentMethod->name}",
                ],
            ]
        );

        ActivityLogger::log(
            action: 'create',
            module: 'journals',
            description: "Mencatat Biaya Umum ({$entry->journal_no}): {$validated['description']} sebesar " . Format::rupiah($amount) . " via {$paymentMethod->name}.",
            subject: $entry,
            newValues: ['journal_no' => $entry->journal_no, 'amount' => $amount, 'coa' => $expenseCoa->name]
        );

        return redirect()->route('journals.index')
            ->with('success', "Biaya umum berhasil dicatat ke Jurnal {$entry->journal_no}.");
    }

    public function storeOpeningBalance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'amount' => ['required', 'string'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $amount = Format::parseRupiah($validated['amount']);
        if ($amount <= 0) {
            return back()->withInput()->with('error', 'Nominal saldo awal / modal harus lebih dari Rp 0.');
        }

        $paymentMethod = PaymentMethod::with('coa')->findOrFail($validated['payment_method_id']);

        $entry = JournalService::record(
            entryDate: $validated['entry_date'],
            description: $validated['description'],
            lines: [
                [
                    'coa_id' => $paymentMethod->coa_id,
                    'debit' => $amount,
                    'credit' => 0,
                    'memo' => "Kas / Saldo Awal {$paymentMethod->name}",
                ],
                [
                    'coa_id' => JournalService::coaIdByCode('3101'),
                    'debit' => 0,
                    'credit' => $amount,
                    'memo' => 'Modal Awal',
                ],
            ]
        );

        ActivityLogger::log(
            action: 'create',
            module: 'journals',
            description: "Mencatat Saldo Awal / Setor Modal ({$entry->journal_no}): " . Format::rupiah($amount) . " ke {$paymentMethod->name}.",
            subject: $entry,
            newValues: ['journal_no' => $entry->journal_no, 'amount' => $amount, 'payment_method' => $paymentMethod->name]
        );

        return redirect()->route('journals.index')
            ->with('success', "Saldo awal / modal berhasil dicatat ke Jurnal {$entry->journal_no}.");
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'from_payment_method_id' => ['required', 'exists:payment_methods,id'],
            'to_payment_method_id' => ['required', 'exists:payment_methods,id', 'different:from_payment_method_id'],
            'amount' => ['required', 'string'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $amount = Format::parseRupiah($validated['amount']);
        if ($amount <= 0) {
            return back()->withInput()->with('error', 'Nominal transfer harus lebih dari Rp 0.');
        }

        $fromPm = PaymentMethod::with('coa')->findOrFail($validated['from_payment_method_id']);
        $toPm = PaymentMethod::with('coa')->findOrFail($validated['to_payment_method_id']);

        $entry = JournalService::record(
            entryDate: $validated['entry_date'],
            description: $validated['description'],
            lines: [
                [
                    'coa_id' => $toPm->coa_id,
                    'debit' => $amount,
                    'credit' => 0,
                    'memo' => "Masuk ke {$toPm->name}",
                ],
                [
                    'coa_id' => $fromPm->coa_id,
                    'debit' => 0,
                    'credit' => $amount,
                    'memo' => "Keluar dari {$fromPm->name}",
                ],
            ]
        );

        ActivityLogger::log(
            action: 'create',
            module: 'journals',
            description: "Mencatat Mutasi Kas/Bank ({$entry->journal_no}): " . Format::rupiah($amount) . " dari {$fromPm->name} ke {$toPm->name}.",
            subject: $entry,
            newValues: ['journal_no' => $entry->journal_no, 'amount' => $amount, 'from' => $fromPm->name, 'to' => $toPm->name]
        );

        return redirect()->route('journals.index')
            ->with('success', "Mutasi dana antar kas/bank berhasil dicatat ke Jurnal {$entry->journal_no}.");
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.coa_id' => ['required', 'exists:chart_of_accounts,id'],
            'lines.*.debit' => ['nullable', 'string'],
            'lines.*.credit' => ['nullable', 'string'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ]);

        $parsedLines = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($validated['lines'] as $line) {
            $debit = Format::parseRupiah($line['debit'] ?? 0);
            $credit = Format::parseRupiah($line['credit'] ?? 0);

            if ($debit <= 0 && $credit <= 0) {
                continue;
            }
            if ($debit > 0 && $credit > 0) {
                return back()->withInput()->with('error', 'Satu baris jurnal hanya boleh mengisi Debit ATAU Kredit saja.');
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            $parsedLines[] = [
                'coa_id' => (int) $line['coa_id'],
                'debit' => $debit,
                'credit' => $credit,
                'memo' => $line['memo'] ?? null,
            ];
        }

        if (count($parsedLines) < 2) {
            return back()->withInput()->with('error', 'Jurnal minimal harus memiliki 2 baris (Debit dan Kredit).');
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->withInput()->with('error', 'Jurnal tidak seimbang! Total Debit (' . Format::rupiah($totalDebit) . ') harus sama dengan Total Kredit (' . Format::rupiah($totalCredit) . ').');
        }

        $entry = JournalService::record(
            entryDate: $validated['entry_date'],
            description: $validated['description'],
            lines: $parsedLines
        );

        ActivityLogger::log(
            action: 'create',
            module: 'journals',
            description: "Membuat Jurnal Umum Manual ({$entry->journal_no}): {$validated['description']} senilai " . Format::rupiah($totalDebit) . '.',
            subject: $entry,
            newValues: ['journal_no' => $entry->journal_no, 'total' => $totalDebit]
        );

        return redirect()->route('journals.index')
            ->with('success', "Jurnal Umum {$entry->journal_no} berhasil disimpan.");
    }
}

