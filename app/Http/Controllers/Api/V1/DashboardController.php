<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\DashboardController as WebDashboardController;
use App\Models\ActivityLog;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pilgrim;
use App\Models\Registration;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends BaseApiController
{
    public function index(): JsonResponse
    {
        $stats = [
            'active_packages' => Package::where('status', 'open')->count(),
            'total_pilgrims' => Pilgrim::count(),
            'active_registrations' => Registration::where('status', 'active')->count(),
            'total_receivable' => (float) Registration::where('status', 'active')->sum('remaining_balance'),
            'total_receivable_fmt' => Format::rupiah(Registration::where('status', 'active')->sum('remaining_balance')),
            'pending_equipment' => Registration::where('status', 'active')
                ->whereIn('equipment_status', ['pending', 'partial'])
                ->count(),
            'total_payments_this_month' => (float) Payment::whereMonth('payment_date', now()->month)
                ->whereYear('payment_date', now()->year)
                ->sum('amount'),
            'total_savings' => (float) Pilgrim::sum('savings_balance'),
            'total_savings_fmt' => Format::rupiah(Pilgrim::sum('savings_balance')),
            'saving_pilgrims_count' => Pilgrim::where('savings_balance', '>', 0)->count(),
        ];

        $activePackages = Package::where('status', 'open')
            ->withCount(['registrations' => fn ($q) => $q->whereIn('status', ['active', 'departed'])])
            ->orderBy('departure_date')
            ->get()
            ->map(fn (Package $pkg) => [
                'id' => $pkg->id,
                'code' => $pkg->code,
                'name' => $pkg->name,
                'type' => strtoupper((string) ($pkg->type ?? 'UMROH')),
                'departure_date' => $pkg->departure_date?->format('Y-m-d'),
                'quota' => (int) $pkg->quota,
                'registrations_count' => (int) $pkg->registrations_count,
                'base_price' => (float) $pkg->base_price,
                'banner_url' => $pkg->banner_path ? asset('storage/' . $pkg->banner_path) : null,
            ]);

        $recentActivities = ActivityLog::with('user')
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn (ActivityLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'module' => $log->module,
                'description' => $log->description,
                'user_name' => $log->user?->name ?? 'Sistem',
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return $this->ok([
            'stats' => $stats,
            'active_packages' => $activePackages,
            'recent_activities' => $recentActivities,
        ]);
    }

    public function quickSearch(Request $request): JsonResponse
    {
        $res = app(WebDashboardController::class)->quickSearch($request);

        return $this->ok(json_decode($res->getContent(), true));
    }

    public function pilgrimSummary(Pilgrim $pilgrim): JsonResponse
    {
        $res = app(WebDashboardController::class)->pilgrimSummary($pilgrim);

        return $this->ok(json_decode($res->getContent(), true));
    }

    public function packageMonitor(Package $package): JsonResponse
    {
        $res = app(WebDashboardController::class)->packageMonitor($package);

        return $this->ok(json_decode($res->getContent(), true));
    }

    public function savings(): JsonResponse
    {
        $list = Pilgrim::with(['registrations' => fn ($q) => $q->where('status', 'active')->with('package')->latest()])
            ->where('savings_balance', '>', 0)
            ->orderByDesc('savings_balance')
            ->get()
            ->map(function (Pilgrim $p) {
                $activeReg = $p->registrations->first();

                return [
                    'id' => $p->id,
                    'full_name' => $p->full_name,
                    'nik' => $p->nik,
                    'phone' => $p->phone,
                    'savings_balance' => (float) $p->savings_balance,
                    'savings_balance_fmt' => Format::rupiah($p->savings_balance),
                    'has_active_package' => (bool) $activeReg,
                    'active_package_name' => $activeReg?->package?->name,
                    'active_registration_id' => $activeReg?->id,
                ];
            });

        return $this->ok([
            'total_savings' => (float) $list->sum('savings_balance'),
            'pilgrims' => $list,
        ]);
    }
}

