<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoaController extends Controller
{
    public function index(): View
    {
        $roots = ChartOfAccount::whereNull('parent_id')
            ->with('childrenRecursive')
            ->orderBy('code')
            ->get();

        $parentGroups = ChartOfAccount::where('is_header', true)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('master.coa.index', compact('roots', 'parentGroups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['required', 'exists:chart_of_accounts,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:30', 'unique:chart_of_accounts,code'],
            'is_header' => ['nullable', 'boolean'],
        ]);

        $parent = ChartOfAccount::findOrFail($validated['parent_id']);

        $code = $validated['code'] ?: $this->generateNextCode($parent);

        $coa = ChartOfAccount::create([
            'parent_id' => $parent->id,
            'code' => $code,
            'name' => $validated['name'],
            'category' => $parent->category,
            'normal_balance' => $parent->normal_balance,
            'is_header' => (bool) ($validated['is_header'] ?? false),
            'is_system' => false,
            'is_active' => true,
        ]);

        ActivityLogger::log(
            action: 'create',
            module: 'coa',
            description: "Menambah akun COA baru: {$coa->code} - {$coa->name} (di bawah {$parent->name}).",
            subject: $coa,
            newValues: $coa->toArray()
        );

        return redirect()->route('coa.index')->with('success', "Akun {$coa->code} - {$coa->name} berhasil ditambahkan.");
    }

    public function update(Request $request, ChartOfAccount $coa): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $coa->only(['name', 'is_active']);

        $coa->update([
            'name' => $validated['name'],
            'is_active' => $coa->is_system ? true : $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            action: 'update',
            module: 'coa',
            description: "Memperbarui akun COA: {$coa->code} - {$coa->name}.",
            subject: $coa,
            oldValues: $old,
            newValues: $coa->only(['name', 'is_active'])
        );

        return redirect()->route('coa.index')->with('success', "Akun {$coa->code} - {$coa->name} berhasil diperbarui.");
    }

    public function destroy(ChartOfAccount $coa): RedirectResponse
    {
        if ($coa->is_system) {
            return back()->with('error', 'Akun bawaan sistem tidak dapat dihapus.');
        }

        if ($coa->children()->exists() || $coa->journalLines()->exists() || $coa->paymentMethods()->exists() || $coa->expenseTypes()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena masih memiliki sub-akun atau sudah digunakan pada transaksi/master.');
        }

        $old = $coa->toArray();
        $label = "{$coa->code} - {$coa->name}";
        $coa->delete();

        ActivityLogger::log(
            action: 'delete',
            module: 'coa',
            description: "Menghapus akun COA: {$label}.",
            oldValues: $old
        );

        return redirect()->route('coa.index')->with('success', "Akun {$label} berhasil dihapus.");
    }

    protected function generateNextCode(ChartOfAccount $parent): string
    {
        $lastChild = ChartOfAccount::where('parent_id', $parent->id)
            ->orderByDesc('code')
            ->first();

        if ($lastChild && is_numeric($lastChild->code)) {
            $candidate = (int) $lastChild->code + 1;
        } elseif (is_numeric($parent->code)) {
            $candidate = (int) $parent->code + 1;
        } else {
            return strtoupper(substr($parent->code, 0, 6)) . '-' . rand(10, 99);
        }

        while (ChartOfAccount::where('code', (string) $candidate)->exists()) {
            $candidate++;
        }

        return (string) $candidate;
    }
}

