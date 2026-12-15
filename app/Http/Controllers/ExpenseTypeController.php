<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\ExpenseType;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseTypeController extends Controller
{
    public function index(): View
    {
        $expenseTypes = ExpenseType::with('coa')->orderBy('name')->get();

        $expenseCoas = ChartOfAccount::where('category', 'expense')
            ->where('is_header', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('master.expense-types.index', compact('expenseTypes', 'expenseCoas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'coa_id' => ['required', 'exists:chart_of_accounts,id'],
        ]);

        $expenseType = ExpenseType::create([
            ...$validated,
            'is_active' => true,
        ]);

        ActivityLogger::log(
            action: 'create',
            module: 'expense_types',
            description: "Menambah jenis biaya paket: {$expenseType->name}.",
            subject: $expenseType,
            newValues: $expenseType->toArray()
        );

        return redirect()->route('expense-types.index')->with('success', "Jenis biaya {$expenseType->name} berhasil ditambahkan.");
    }

    public function update(Request $request, ExpenseType $expenseType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'coa_id' => ['required', 'exists:chart_of_accounts,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $expenseType->toArray();

        $expenseType->update([
            'name' => $validated['name'],
            'coa_id' => $validated['coa_id'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            action: 'update',
            module: 'expense_types',
            description: "Memperbarui jenis biaya paket: {$expenseType->name}.",
            subject: $expenseType,
            oldValues: $old,
            newValues: $expenseType->toArray()
        );

        return redirect()->route('expense-types.index')->with('success', "Jenis biaya {$expenseType->name} berhasil diperbarui.");
    }
}

