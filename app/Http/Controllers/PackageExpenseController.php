<?php

namespace App\Http\Controllers;

use App\Models\ExpenseType;
use App\Models\Package;
use App\Models\PackageExpense;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\JournalService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PackageExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $query = PackageExpense::with(['package', 'expenseType.coa', 'paymentMethod', 'creator'])
            ->latest('expense_date')
            ->latest('id');

        if ($request->filled('package_id')) {
            $query->where('package_id', $request->integer('package_id'));
        }

        if ($request->filled('expense_type_id')) {
            $query->where('expense_type_id', $request->integer('expense_type_id'));
        }

        $expenses = $query->paginate(15)->withQueryString();
        $totalFiltered = (clone $query)->sum('amount');

        $packages = Package::orderByDesc('departure_date')->get();
        $expenseTypes = ExpenseType::with('coa')->where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::with('coa')->where('is_active', true)->orderBy('name')->get();

        return view('expenses.index', compact('expenses', 'totalFiltered', 'packages', 'expenseTypes', 'paymentMethods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'expense_type_id' => ['required', 'exists:expense_types,id'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'string'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'proof_photo' => ['nullable', 'image', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = Format::parseRupiah($validated['amount']);
        if ($amount <= 0) {
            return back()->withInput()->with('error', 'Nominal pengeluaran harus lebih dari Rp 0.');
        }

        $package = Package::findOrFail($validated['package_id']);
        $expenseType = ExpenseType::with('coa')->findOrFail($validated['expense_type_id']);
        $paymentMethod = PaymentMethod::with('coa')->findOrFail($validated['payment_method_id']);

        DB::transaction(function () use ($validated, $request, $package, $expenseType, $paymentMethod, $amount) {
            $prefix = Setting::getValue('expense_prefix', 'EXP') . '-' . date('Ym', strtotime($validated['expense_date'])) . '-';
            $lastNo = PackageExpense::where('expense_no', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->value('expense_no');
            $nextSeq = $lastNo ? ((int) substr($lastNo, -4) + 1) : 1;
            $expenseNo = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $proofPath = $request->hasFile('proof_photo')
                ? $request->file('proof_photo')->store('expenses', 'public')
                : null;

            $expense = PackageExpense::create([
                'expense_no' => $expenseNo,
                'package_id' => $package->id,
                'expense_type_id' => $expenseType->id,
                'expense_date' => $validated['expense_date'],
                'amount' => $amount,
                'payment_method_id' => $paymentMethod->id,
                'vendor_name' => $validated['vendor_name'] ?? null,
                'proof_photo_path' => $proofPath,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            JournalService::record(
                entryDate: $validated['expense_date'],
                description: "Biaya {$expenseType->name} ({$expenseNo}) - Paket {$package->name}",
                lines: [
                    [
                        'coa_id' => $expenseType->coa_id,
                        'debit' => $amount,
                        'credit' => 0,
                        'memo' => $expenseType->name . ($validated['vendor_name'] ? " ({$validated['vendor_name']})" : ''),
                    ],
                    [
                        'coa_id' => $paymentMethod->coa_id,
                        'debit' => 0,
                        'credit' => $amount,
                        'memo' => "Kas keluar via {$paymentMethod->name}",
                    ],
                ],
                referenceType: PackageExpense::class,
                referenceId: $expense->id
            );

            ActivityLogger::log(
                action: 'expense',
                module: 'package_expenses',
                description: "Mencatat kas keluar biaya {$expenseType->name} sebesar " . Format::rupiah($amount) . " untuk paket {$package->name} via {$paymentMethod->name}.",
                subject: $expense,
                newValues: $expense->toArray()
            );
        });

        return redirect()->route('expenses.index')
            ->with('success', "Pengeluaran {$expenseType->name} sebesar " . Format::rupiah($amount) . ' berhasil dicatat & dijurnal otomatis.');
    }
}

