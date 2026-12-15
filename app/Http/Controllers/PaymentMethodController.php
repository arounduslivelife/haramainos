<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\PaymentMethod;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        $paymentMethods = PaymentMethod::with('coa')->orderBy('name')->get();

        $cashBankCoas = ChartOfAccount::where('category', 'asset')
            ->where('is_header', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('master.payment-methods.index', compact('paymentMethods', 'cashBankCoas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'coa_id' => ['required', 'exists:chart_of_accounts,id'],
        ]);

        $method = PaymentMethod::create([
            ...$validated,
            'is_active' => true,
        ]);

        ActivityLogger::log(
            action: 'create',
            module: 'payment_methods',
            description: "Menambah jenis pembayaran: {$method->name}.",
            subject: $method,
            newValues: $method->toArray()
        );

        return redirect()->route('payment-methods.index')->with('success', "Jenis pembayaran {$method->name} berhasil ditambahkan.");
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'coa_id' => ['required', 'exists:chart_of_accounts,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $paymentMethod->toArray();

        $paymentMethod->update([
            'name' => $validated['name'],
            'account_number' => $validated['account_number'] ?? null,
            'account_holder' => $validated['account_holder'] ?? null,
            'coa_id' => $validated['coa_id'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            action: 'update',
            module: 'payment_methods',
            description: "Memperbarui jenis pembayaran: {$paymentMethod->name}.",
            subject: $paymentMethod,
            oldValues: $old,
            newValues: $paymentMethod->toArray()
        );

        return redirect()->route('payment-methods.index')->with('success', "Jenis pembayaran {$paymentMethod->name} berhasil diperbarui.");
    }
}

