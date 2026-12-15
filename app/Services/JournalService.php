<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class JournalService
{
    /**
     * Create a balanced double-entry journal entry.
     *
     * @param array<int, array{coa_id: int, debit?: float|int, credit?: float|int, memo?: string|null}> $lines
     */
    public static function record(
        string $entryDate,
        string $description,
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $createdBy = null
    ): JournalEntry {
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $totalDebit += round((float) ($line['debit'] ?? 0), 2);
            $totalCredit += round((float) ($line['credit'] ?? 0), 2);
        }

        if (abs($totalDebit - $totalCredit) > 0.01 || $totalDebit <= 0) {
            throw new InvalidArgumentException("Jurnal tidak seimbang (Debit: {$totalDebit}, Kredit: {$totalCredit}).");
        }

        return DB::transaction(function () use ($entryDate, $description, $lines, $referenceType, $referenceId, $createdBy) {
            $prefix = 'JRN-' . date('Ym', strtotime($entryDate)) . '-';
            $last = JournalEntry::where('journal_no', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->value('journal_no');

            $nextSeq = $last ? ((int) substr($last, -4) + 1) : 1;
            $journalNo = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $entry = JournalEntry::create([
                'journal_no' => $journalNo,
                'entry_date' => $entryDate,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'created_by' => $createdBy ?? Auth::id(),
            ]);

            foreach ($lines as $line) {
                $debit = round((float) ($line['debit'] ?? 0), 2);
                $credit = round((float) ($line['credit'] ?? 0), 2);

                if ($debit <= 0 && $credit <= 0) {
                    continue;
                }

                $entry->lines()->create([
                    'coa_id' => $line['coa_id'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            return $entry;
        });
    }

    public static function coaIdByCode(string $code): int
    {
        $coa = ChartOfAccount::where('code', $code)->firstOrFail();

        return $coa->id;
    }
}

