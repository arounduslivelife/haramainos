<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Pilgrim;
use App\Models\PilgrimSavingLedger;
use App\Models\Registration;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\JournalService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Payment::with([
            'registration.pilgrim',
            'registration.package',
            'items.pilgrim',
            'items.registration.package',
            'paymentMethod',
            'receiver',
        ])
            ->latest('payment_date')
            ->latest('id');

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('receipt_no', 'like', "%{$s}%")
                    ->orWhere('payer_name', 'like', "%{$s}%")
                    ->orWhereHas('registration.pilgrim', fn ($pq) => $pq->where('full_name', 'like', "%{$s}%"))
                    ->orWhereHas('items.pilgrim', fn ($pq) => $pq->where('full_name', 'like', "%{$s}%"))
                    ->orWhereHas('registration', fn ($rq) => $rq->where('registration_no', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id', $request->integer('payment_method_id'));
        }

        $payments = $query->paginate(15)->withQueryString();
        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('name')->get();

        return view('payments.index', compact('payments', 'paymentMethods'));
    }

    public function create(Request $request): View
    {
        $pilgrims = Pilgrim::with([
            'registrations' => fn ($q) => $q->with('package')
                ->whereIn('status', ['active', 'departed'])
                ->where('remaining_balance', '>', 0)
                ->latest('id'),
        ])
            ->orderBy('full_name')
            ->get();

        $paymentMethods = PaymentMethod::with('coa')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $pilgrimsJson = $pilgrims->mapWithKeys(fn (Pilgrim $p) => [
            (string) $p->id => [
                'id' => $p->id,
                'full_name' => $p->full_name,
                'nik' => $p->nik,
                'savings_balance' => (float) $p->savings_balance,
                'active_regs' => $p->registrations->map(fn (Registration $r) => [
                    'id' => $r->id,
                    'registration_no' => $r->registration_no,
                    'package_name' => $r->package?->name ?? 'Paket',
                    'remaining_balance' => (float) $r->remaining_balance,
                    'total_paid' => (float) $r->total_paid,
                ])->values()->all(),
            ],
        ]);

        // Preselect dari ?registration_id= atau ?pilgrim_id=
        $initialRows = [];
        $initialPayer = '';
        if ($request->filled('registration_id')) {
            $reg = Registration::with('pilgrim')->find($request->integer('registration_id'));
            if ($reg && $reg->pilgrim) {
                $initialPayer = $reg->pilgrim->full_name;
                $initialRows[] = [
                    'pilgrim_id' => (string) $reg->pilgrim_id,
                    'allocation' => 'reg:' . $reg->id,
                    'amount' => '',
                    'notes' => '',
                ];
            }
        } elseif ($request->filled('pilgrim_id')) {
            $p = Pilgrim::find($request->integer('pilgrim_id'));
            if ($p) {
                $initialPayer = $p->full_name;
                $firstReg = $pilgrimsJson[(string) $p->id]['active_regs'][0] ?? null;
                $initialRows[] = [
                    'pilgrim_id' => (string) $p->id,
                    'allocation' => $firstReg ? ('reg:' . $firstReg['id']) : 'savings',
                    'amount' => '',
                    'notes' => '',
                ];
            }
        }

        if (empty($initialRows)) {
            $initialRows[] = [
                'pilgrim_id' => '',
                'allocation' => 'savings',
                'amount' => '',
                'notes' => '',
            ];
        }

        return view('payments.create', compact(
            'pilgrims',
            'pilgrimsJson',
            'paymentMethods',
            'initialRows',
            'initialPayer'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payer_name' => ['required', 'string', 'max:150'],
            'payment_date' => ['required', 'date'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'proof_photo' => ['nullable', 'image', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.pilgrim_id' => ['required', 'exists:pilgrims,id'],
            'items.*.allocation' => ['required', 'string'],
            'items.*.amount' => ['required', 'string'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $parsedItems = [];
        $grandTotal = 0.0;
        foreach ($validated['items'] as $row) {
            $amt = Format::parseRupiah($row['amount']);
            if ($amt <= 0) {
                continue;
            }
            $parsedItems[] = [
                'pilgrim_id' => (int) $row['pilgrim_id'],
                'allocation' => trim((string) $row['allocation']),
                'amount' => $amt,
                'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
            ];
            $grandTotal += $amt;
        }

        if (empty($parsedItems) || $grandTotal <= 0) {
            return back()->withInput()->with('error', 'Minimal harus ada 1 baris jemaah dengan nominal lebih dari Rp 0.');
        }

        $paymentMethod = PaymentMethod::with('coa')->findOrFail($validated['payment_method_id']);

        $payment = DB::transaction(function () use ($validated, $request, $parsedItems, $grandTotal, $paymentMethod) {
            $prefix = Setting::getValue('receipt_prefix', 'KWT') . '-' . date('Ym', strtotime($validated['payment_date'])) . '-';
            $lastNo = Payment::where('receipt_no', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->value('receipt_no');
            $nextSeq = $lastNo ? ((int) substr($lastNo, -4) + 1) : 1;
            $receiptNo = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $proofPath = $request->hasFile('proof_photo')
                ? $request->file('proof_photo')->store('payments', 'public')
                : null;

            $packageTotal = 0.0;
            $savingsTotal = 0.0;
            $singleRegId = null;
            $resolvedLines = [];

            foreach ($parsedItems as $item) {
                $pilgrim = Pilgrim::findOrFail($item['pilgrim_id']);
                $alloc = $item['allocation'];
                $registration = null;
                $allocType = 'savings';

                if (str_starts_with($alloc, 'reg:')) {
                    $regId = (int) substr($alloc, 4);
                    $registration = Registration::with('package')
                        ->where('id', $regId)
                        ->where('pilgrim_id', $pilgrim->id)
                        ->first();
                    if ($registration) {
                        $allocType = 'package';
                    }
                }

                if ($allocType === 'package') {
                    $packageTotal += $item['amount'];
                } else {
                    $savingsTotal += $item['amount'];
                }

                $resolvedLines[] = [
                    'pilgrim' => $pilgrim,
                    'registration' => $registration,
                    'allocation_type' => $allocType,
                    'amount' => $item['amount'],
                    'notes' => $item['notes'],
                ];
            }

            // Tentukan payment_type header
            if (count($resolvedLines) === 1 && $resolvedLines[0]['allocation_type'] === 'package') {
                $singleReg = $resolvedLines[0]['registration'];
                $singleRegId = $singleReg->id;
                $newRem = max(0, (float) $singleReg->remaining_balance - $resolvedLines[0]['amount']);
                $paymentType = $newRem <= 0 ? 'full' : ((float) $singleReg->total_paid <= 0 ? 'dp' : 'installment');
            } elseif ($packageTotal <= 0 && $savingsTotal > 0) {
                $paymentType = 'savings';
            } else {
                $paymentType = 'multi';
            }

            $payment = Payment::create([
                'receipt_no' => $receiptNo,
                'payer_name' => trim($validated['payer_name']),
                'registration_id' => $singleRegId,
                'payment_type' => $paymentType,
                'payment_date' => $validated['payment_date'],
                'amount' => $grandTotal,
                'payment_method_id' => $paymentMethod->id,
                'proof_photo_path' => $proofPath,
                'notes' => $validated['notes'] ?? null,
                'received_by' => Auth::id(),
            ]);

            $summaryNames = [];
            foreach ($resolvedLines as $line) {
                /** @var Pilgrim $pilgrim */
                $pilgrim = $line['pilgrim'];
                /** @var Registration|null $registration */
                $registration = $line['registration'];
                $amt = $line['amount'];

                $payment->items()->create([
                    'pilgrim_id' => $pilgrim->id,
                    'registration_id' => $registration?->id,
                    'allocation_type' => $line['allocation_type'],
                    'amount' => $amt,
                    'notes' => $line['notes'],
                ]);

                if ($line['allocation_type'] === 'package' && $registration) {
                    $newTotalPaid = round((float) $registration->total_paid + $amt, 2);
                    $newRemaining = max(0, round((float) $registration->total_price - $newTotalPaid, 2));
                    $pStatus = $newRemaining <= 0 ? 'paid' : ((float) $registration->total_paid <= 0 ? 'dp' : 'partial');

                    $registration->update([
                        'total_paid' => $newTotalPaid,
                        'remaining_balance' => $newRemaining,
                        'payment_status' => $pStatus,
                    ]);
                    $summaryNames[] = "{$pilgrim->full_name} (Paket)";
                } else {
                    $newBal = round((float) $pilgrim->savings_balance + $amt, 2);
                    $pilgrim->update(['savings_balance' => $newBal]);

                    PilgrimSavingLedger::create([
                        'pilgrim_id' => $pilgrim->id,
                        'payment_id' => $payment->id,
                        'direction' => 'in',
                        'amount' => $amt,
                        'balance_after' => $newBal,
                        'description' => "Setoran tabungan via Kwitansi {$receiptNo} (Pembayar: {$payment->payer_name})",
                        'created_by' => Auth::id(),
                    ]);
                    $summaryNames[] = "{$pilgrim->full_name} (Tabungan)";
                }
            }

            // Jurnal Akuntansi Otomatis (1 jurnal terpadu untuk seluruh kwitansi)
            $journalLines = [
                [
                    'coa_id' => $paymentMethod->coa_id,
                    'debit' => $grandTotal,
                    'credit' => 0,
                    'memo' => "Kwitansi {$receiptNo} dari {$payment->payer_name} ({$paymentMethod->name})",
                ],
            ];
            if ($packageTotal > 0) {
                $journalLines[] = [
                    'coa_id' => JournalService::coaIdByCode('2101'),
                    'debit' => 0,
                    'credit' => $packageTotal,
                    'memo' => "Uang Muka Paket via {$receiptNo}",
                ];
            }
            if ($savingsTotal > 0) {
                $journalLines[] = [
                    'coa_id' => JournalService::coaIdByCode('2102'),
                    'debit' => 0,
                    'credit' => $savingsTotal,
                    'memo' => "Tabungan Jemaah via {$receiptNo}",
                ];
            }

            JournalService::record(
                entryDate: $validated['payment_date'],
                description: "Kwitansi {$receiptNo} dari {$payment->payer_name} — " . implode(', ', array_slice($summaryNames, 0, 3)) . (count($summaryNames) > 3 ? ' dll.' : ''),
                lines: $journalLines,
                referenceType: Payment::class,
                referenceId: $payment->id
            );

            ActivityLogger::log(
                action: 'create',
                module: 'payments',
                description: "Menerbitkan Kwitansi {$receiptNo} sebesar " . Format::rupiah($grandTotal) . " dari {$payment->payer_name} untuk " . count($resolvedLines) . ' jemaah.',
                subject: $payment,
                newValues: $payment->toArray()
            );

            return $payment;
        });

        return redirect()->route('payments.index')
            ->with('success', "Kwitansi {$payment->receipt_no} sebesar " . Format::rupiah($payment->amount) . ' berhasil diterbitkan!');
    }
}
