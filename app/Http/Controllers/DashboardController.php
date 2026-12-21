<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pilgrim;
use App\Models\Registration;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'active_packages' => Package::where('status', 'open')->count(),
            'total_pilgrims' => Pilgrim::count(),
            'active_registrations' => Registration::where('status', 'active')->count(),
            'total_receivable' => (float) Registration::where('status', 'active')->sum('remaining_balance'),
            'pending_equipment' => Registration::where('status', 'active')
                ->whereIn('equipment_status', ['pending', 'partial'])
                ->count(),
            'total_payments_this_month' => (float) Payment::whereMonth('payment_date', now()->month)
                ->whereYear('payment_date', now()->year)
                ->sum('amount'),
            'total_savings' => (float) Pilgrim::sum('savings_balance'),
            'saving_pilgrims_count' => Pilgrim::where('savings_balance', '>', 0)->count(),
        ];

        $savingPilgrims = Pilgrim::with(['registrations' => fn ($q) => $q->where('status', 'active')->with('package')->latest()])
            ->where('savings_balance', '>', 0)
            ->orderByDesc('savings_balance')
            ->get(['id', 'full_name', 'nik', 'phone', 'savings_balance']);

        $recentActivities = ActivityLog::with('user')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $activePackages = Package::where('status', 'open')
            ->with(['registrations' => function ($q) {
                $q->whereIn('status', ['active', 'departed'])
                    ->with(['pilgrim.activePassport', 'passport', 'equipments.equipmentItem']);
            }])
            ->orderBy('departure_date')
            ->get()
            ->map(function (Package $pkg) {
                $readyCount = 0;
                $attentionCount = 0;
                foreach ($pkg->registrations as $reg) {
                    $issues = $this->collectRegistrationIssues($reg, $pkg);
                    if (empty($issues)) {
                        $readyCount++;
                    } else {
                        $attentionCount++;
                    }
                }
                $pkg->ready_count = $readyCount;
                $pkg->attention_count = $attentionCount;
                $pkg->registrations_count = $pkg->registrations->count();

                return $pkg;
            });

        return view('dashboard.index', compact('stats', 'recentActivities', 'activePackages', 'savingPilgrims'));
    }

    public function packageMonitor(Package $package): JsonResponse
    {
        $registrations = Registration::with([
            'package',
            'pilgrim.activePassport',
            'passport',
            'equipments.equipmentItem',
        ])
            ->where('package_id', $package->id)
            ->whereIn('status', ['active', 'departed'])
            ->get()
            ->sortBy(function (Registration $reg) {
                $kk = $reg->pilgrim?->no_kk ?: 'ZZZZZZZZZZZZZZZZ';

                return $kk . '|' . mb_strtoupper((string) $reg->pilgrim?->full_name);
            })
            ->values();

        $kkCounts = $registrations->map(fn ($r) => $r->pilgrim?->no_kk)->filter()->countBy();

        $rows = $registrations->map(function (Registration $reg) use ($package, $kkCounts) {
            $p = $reg->pilgrim;
            $pp = $reg->passport ?? $p->activePassport;
            $issues = $this->collectRegistrationIssues($reg, $package);
            $kk = $p->no_kk ?: '';

            return [
                'id' => $reg->id,
                'registration_no' => $reg->registration_no,
                'pilgrim_id' => $p->id,
                'full_name' => $p->full_name,
                'nik' => $p->nik,
                'no_kk' => $kk,
                'family_size' => $kk !== '' ? (int) ($kkCounts[$kk] ?? 1) : 1,
                'gender' => $p->gender,
                'age' => $p->age,
                'room_type' => strtoupper((string) $reg->room_type),
                'room_number' => $reg->room_number,
                'passport_number' => $pp?->passport_number,
                'mahrom_name' => $reg->mahrom_name,
                'mahrom_relation' => $reg->mahrom_relation,
                'needs_wheelchair' => (bool) $reg->needs_wheelchair,
                'medical_history' => $p->medical_history,
                'notes' => trim(implode(' • ', array_filter([$reg->notes, $p->notes]))),
                'is_ready' => empty($issues),
                'issues_count' => count($issues),
                'issues' => $issues,
                'detail_url' => route('registrations.show', $reg),
                'pilgrim_url' => route('pilgrims.show', $p),
            ];
        })->values();

        return response()->json([
            'package' => [
                'id' => $package->id,
                'code' => $package->code,
                'name' => $package->name,
                'departure_date' => $package->departure_date->format('d M Y'),
                'quota' => $package->quota,
                'base_price' => Format::rupiah($package->base_price),
                'banner_url' => $package->banner_path ? asset('storage/' . $package->banner_path) : null,
                'operations_url' => route('operations.index', ['package_id' => $package->id]),
            ],
            'summary' => [
                'total' => $rows->count(),
                'ready' => $rows->where('is_ready', true)->count(),
                'attention' => $rows->where('is_ready', false)->count(),
            ],
            'pilgrims' => $rows,
        ]);
    }

    /**
     * Kumpulkan seluruh kekurangan & anomali pada 1 pendaftaran jemaah.
     *
     * @return array<int, array{category: string, severity: string, message: string}>
     */
    protected function collectRegistrationIssues(Registration $reg, Package $package): array
    {
        $issues = [];
        $p = $reg->pilgrim;
        $pp = $reg->passport ?? $p?->activePassport;

        // 1. Anomali perbedaan ejaan nama (KTP vs Paspor / Dokumen Pendukung)
        foreach ($reg->nameDiscrepancies() as $warn) {
            $issues[] = [
                'category' => 'Beda Ejaan Nama',
                'severity' => 'danger',
                'message' => "{$warn['source']}: tertulis \"{$warn['printed_name']}\", berbeda dengan KTP \"{$warn['ktp_name']}\".",
            ];
        }

        // 2. Validasi Paspor (Kosong / Expired / < 6 Bulan sebelum berangkat)
        $pStatus = $reg->passportValidityStatus();
        if ($pStatus === 'missing') {
            $issues[] = [
                'category' => 'Paspor',
                'severity' => 'warning',
                'message' => 'Belum memiliki paspor yang tertaut pada transaksi ini.',
            ];
        } elseif ($pStatus === 'expired') {
            $issues[] = [
                'category' => 'Paspor',
                'severity' => 'danger',
                'message' => 'Paspor sudah kedaluwarsa (' . ($pp?->expiry_date?->format('d M Y') ?? '-') . ') sebelum keberangkatan.',
            ];
        } elseif ($pStatus === 'expiring_soon') {
            $issues[] = [
                'category' => 'Paspor',
                'severity' => 'danger',
                'message' => 'Masa berlaku paspor (' . ($pp?->expiry_date?->format('d M Y') ?? '-') . ') kurang dari 6 bulan dari tanggal berangkat.',
            ];
        } elseif ($pStatus === 'unknown') {
            $issues[] = [
                'category' => 'Paspor',
                'severity' => 'warning',
                'message' => 'Tanggal masa berlaku (expired) paspor belum diisi.',
            ];
        }

        // 3. Status Vaksin
        $vStatus = $p ? $p->effectiveVaccineStatus($package->departure_date) : 'belum';
        if ($vStatus === 'belum') {
            $issues[] = [
                'category' => 'Vaksin',
                'severity' => 'warning',
                'message' => 'Data vaksin jemaah belum tercatat / belum vaksin.',
            ];
        } elseif ($vStatus === 'expired') {
            $issues[] = [
                'category' => 'Vaksin',
                'severity' => 'danger',
                'message' => 'Masa berlaku vaksin kedaluwarsa sebelum keberangkatan.',
            ];
        }

        // 4. Checklist Dokumen Persyaratan yang belum selesai
        $missingDocs = $reg->equipments->filter(function ($e) use ($pp, $vStatus) {
            if (! $e->equipmentItem?->isDocument() || $e->is_submitted) {
                return false;
            }
            if ($e->equipmentItem->code === 'DOC-PASPOR' && $pp !== null) {
                return false;
            }
            if ($e->equipmentItem->code === 'DOC-VAKSIN' && $vStatus === 'aktif') {
                return false;
            }

            return true;
        });
        foreach ($missingDocs as $docEq) {
            $docName = $docEq->equipmentItem?->name ?? 'Dokumen';
            $actionHint = $docEq->ownership === 'company'
                ? 'Sedang / perlu diurus perusahaan'
                : 'Belum diserahkan (minta berkas ke jemaah)';
            $issues[] = [
                'category' => 'Dokumen Kurang',
                'severity' => 'warning',
                'message' => "{$docName} — {$actionHint}.",
            ];
        }

        // 5. Pembayaran belum lunas
        if ((float) $reg->remaining_balance > 0) {
            $issues[] = [
                'category' => 'Pembayaran',
                'severity' => 'warning',
                'message' => 'Sisa tagihan belum lunas: ' . Format::rupiah($reg->remaining_balance) . '.',
            ];
        }

        // 6. Perlengkapan belum selesai diambil
        if ($reg->equipment_status !== 'completed') {
            $pendingItems = $reg->equipments->filter(
                fn ($e) => $e->equipmentItem?->isStocked()
                    && $e->ownership === 'company'
                    && $e->qty_handed_over < $e->qty_required
            );
            if ($pendingItems->isNotEmpty()) {
                $names = $pendingItems->map(fn ($e) => $e->equipmentItem->name)->implode(', ');
                $issues[] = [
                    'category' => 'Perlengkapan',
                    'severity' => 'info',
                    'message' => "Belum diambil: {$names}.",
                ];
            }
        }

        return $issues;
    }

    /**
     * Pencarian cepat jemaah di Dashboard berdasarkan NIK, Nama, No. KK, No. HP, atau No. Paspor.
     */
    public function quickSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $digits = preg_replace('/\D/', '', $q);

        $pilgrims = Pilgrim::with('activePassport')
            ->withCount(['registrations', 'savingLedgers'])
            ->where(function ($query) use ($q, $digits) {
                $query->where('full_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhereHas('passports', fn ($pq) => $pq->where('passport_number', 'like', "%{$q}%"));
                if ($digits !== '') {
                    $query->orWhere('nik', 'like', "%{$digits}%")
                        ->orWhere('no_kk', 'like', "%{$digits}%");
                }
            })
            ->orderBy('full_name')
            ->limit(10)
            ->get()
            ->map(function (Pilgrim $p) {
                return [
                    'id' => $p->id,
                    'full_name' => $p->full_name,
                    'nik' => $p->nik,
                    'no_kk' => $p->no_kk,
                    'phone' => $p->phone,
                    'savings_balance' => (float) $p->savings_balance,
                    'savings_balance_fmt' => Format::rupiah($p->savings_balance),
                    'passport_number' => $p->activePassport?->passport_number,
                    'trx_count' => (int) $p->registrations_count + (int) $p->saving_ledgers_count,
                    'summary_url' => route('dashboard.pilgrim-summary', $p),
                ];
            })
            ->values();

        return response()->json(['results' => $pilgrims]);
    }

    /**
     * Ringkasan 360 derajat satu jemaah untuk popup Dashboard.
     */
    public function pilgrimSummary(Pilgrim $pilgrim): JsonResponse
    {
        $pilgrim->load([
            'activePassport',
            'registrations' => fn ($q) => $q->with(['package', 'passport', 'equipments.equipmentItem'])->latest(),
            'savingLedgers' => fn ($q) => $q->latest()->limit(5),
        ]);

        $family = collect();
        if (! empty($pilgrim->no_kk)) {
            $family = Pilgrim::where('no_kk', $pilgrim->no_kk)
                ->where('id', '!=', $pilgrim->id)
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'nik'])
                ->map(fn (Pilgrim $fm) => [
                    'id' => $fm->id,
                    'full_name' => $fm->full_name,
                    'nik' => $fm->nik,
                    'summary_url' => route('dashboard.pilgrim-summary', $fm),
                ])
                ->values();
        }

        $waNumber = Format::whatsappPhone($pilgrim->phone);
        $pp = $pilgrim->activePassport;

        $registrations = $pilgrim->registrations->map(function (Registration $reg) use ($pilgrim) {
            $docItems = $reg->equipments->filter(fn ($e) => $e->equipmentItem?->isDocument())->values();
            $docsDone = $docItems->filter(fn ($d) => (bool) $d->is_submitted)->count();
            $issues = $reg->package ? $this->collectRegistrationIssues($reg, $reg->package) : [];

            return [
                'id' => $reg->id,
                'registration_no' => $reg->registration_no,
                'package_name' => $reg->package?->name ?? '-',
                'package_code' => $reg->package?->code ?? '-',
                'package_type' => strtoupper((string) ($reg->package?->type ?? 'UMROH')),
                'departure_date' => $reg->package?->departure_date?->format('d M Y') ?? '-',
                'status' => $reg->status,
                'room_type' => strtoupper((string) $reg->room_type),
                'room_number' => $reg->room_number,
                'total_price_fmt' => Format::rupiah($reg->total_price),
                'total_paid_fmt' => Format::rupiah($reg->total_paid),
                'remaining_balance' => (float) $reg->remaining_balance,
                'remaining_balance_fmt' => Format::rupiah($reg->remaining_balance),
                'payment_status' => $reg->payment_status,
                'equipment_status' => $reg->equipment_status,
                'docs_done' => $docsDone,
                'docs_total' => $docItems->count(),
                'docs' => $docItems->map(fn ($d) => [
                    'name' => $d->equipmentItem?->name ?? 'Dokumen',
                    'is_submitted' => (bool) $d->is_submitted,
                    'ownership' => $d->ownership,
                    'file_url' => $d->file_path ? asset('storage/' . $d->file_path) : null,
                    'has_mismatch' => $d->hasNameMismatch($pilgrim->full_name),
                ])->values(),
                'issues' => $issues,
                'detail_url' => route('registrations.show', $reg),
            ];
        })->values();

        $recentSavings = $pilgrim->savingLedgers->map(fn ($l) => [
            'type' => $l->direction === 'credit' ? 'deposit' : 'withdraw',
            'amount_fmt' => Format::rupiah($l->amount),
            'balance_after_fmt' => Format::rupiah($l->balance_after),
            'description' => $l->description,
            'date' => $l->created_at?->format('d M Y') ?? '-',
        ])->values();

        return response()->json([
            'pilgrim' => [
                'id' => $pilgrim->id,
                'full_name' => $pilgrim->full_name,
                'nik' => $pilgrim->nik,
                'no_kk' => $pilgrim->no_kk,
                'gender' => $pilgrim->gender === 'P' ? 'Perempuan' : 'Laki-laki',
                'birth_info' => trim(($pilgrim->birth_place ?: '') . ($pilgrim->birth_date ? ', ' . $pilgrim->birth_date->format('d M Y') : ''), ', '),
                'age' => $pilgrim->age,
                'phone' => $pilgrim->phone,
                'wa_url' => $waNumber ? ('https://wa.me/' . $waNumber) : null,
                'address' => $pilgrim->address,
                'vaccine_status' => $pilgrim->vaccine_status ?? 'belum',
                'savings_balance' => (float) $pilgrim->savings_balance,
                'savings_balance_fmt' => Format::rupiah($pilgrim->savings_balance),
                'ktp_photo_url' => $pilgrim->ktp_photo_path ? asset('storage/' . $pilgrim->ktp_photo_path) : null,
                'profile_url' => route('pilgrims.show', $pilgrim),
                'register_url' => route('registrations.create', ['pilgrim_id' => $pilgrim->id]),
                'payment_url' => route('payments.create', ['pilgrim_id' => $pilgrim->id]),
            ],
            'passport' => $pp ? [
                'number' => $pp->passport_number,
                'expiry_date' => $pp->expiry_date?->format('d M Y'),
                'issuing_office' => $pp->issuing_office,
            ] : null,
            'family' => $family,
            'registrations' => $registrations,
            'recent_savings' => $recentSavings,
        ]);
    }
}
