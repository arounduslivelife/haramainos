<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ReportController as WebReportController;
use App\Models\ActivityLog;
use App\Models\JournalEntry;
use App\Models\PackageExpense;
use App\Models\PurchaseInvoice;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceController extends BaseApiController
{
    public function purchases(Request $request): JsonResponse
    {
        $paginator = PurchaseInvoice::with(['supplier', 'paymentMethod', 'items.equipmentItem'])
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(min(50, max(5, (int) $request->query('per_page', 15))));

        return $this->paginated($paginator);
    }

    public function purchaseShow(PurchaseInvoice $purchase): JsonResponse
    {
        $purchase->load(['supplier', 'paymentMethod', 'items.equipmentItem']);

        return $this->ok($purchase);
    }

    public function inventory(Request $request): JsonResponse
    {
        $q = StockMovement::with(['equipmentItem:id,code,name'])->latest('id');
        if ($request->filled('equipment_item_id')) {
            $q->where('equipment_item_id', (int) $request->query('equipment_item_id'));
        }

        return $this->paginated($q->paginate(min(50, max(5, (int) $request->query('per_page', 20)))));
    }

    public function expenses(Request $request): JsonResponse
    {
        $q = PackageExpense::with(['package:id,code,name', 'expenseType:id,name', 'paymentMethod:id,name'])
            ->latest('expense_date')
            ->latest('id');

        if ($request->filled('package_id')) {
            $q->where('package_id', (int) $request->query('package_id'));
        }

        return $this->paginated($q->paginate(min(50, max(5, (int) $request->query('per_page', 15)))));
    }

    public function journals(Request $request): JsonResponse
    {
        $paginator = JournalEntry::with(['lines.coa:id,code,name', 'creator:id,name'])
            ->latest('entry_date')
            ->latest('id')
            ->paginate(min(50, max(5, (int) $request->query('per_page', 15))));

        return $this->paginated($paginator);
    }

    public function reportTab(Request $request, string $tab): JsonResponse
    {
        $res = app(WebReportController::class)->data($request, $tab);

        return $this->ok(json_decode($res->getContent(), true));
    }

    public function activityLogs(Request $request): JsonResponse
    {
        $paginator = ActivityLog::with('user:id,name,role')
            ->latest('created_at')
            ->paginate(min(50, max(5, (int) $request->query('per_page', 20))));

        return $this->paginated($paginator);
    }
}

