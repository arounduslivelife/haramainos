<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ChartOfAccount;
use App\Models\EquipmentItem;
use App\Models\ExpenseType;
use App\Models\ImmigrationOffice;
use App\Models\Package;
use App\Models\PaymentMethod;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterDataController extends BaseApiController
{
    public function packages(Request $request): JsonResponse
    {
        $q = Package::withCount(['registrations' => fn ($rq) => $rq->whereIn('status', ['active', 'departed'])])
            ->orderByDesc('departure_date');

        if ($request->filled('status')) {
            $q->where('status', (string) $request->query('status'));
        }

        $items = $q->get()->map(fn (Package $p) => [
            'id' => $p->id,
            'code' => $p->code,
            'name' => $p->name,
            'type' => strtoupper((string) ($p->type ?? 'UMROH')),
            'departure_date' => $p->departure_date?->format('Y-m-d'),
            'return_date' => $p->return_date?->format('Y-m-d'),
            'quota' => (int) $p->quota,
            'registrations_count' => (int) $p->registrations_count,
            'base_price' => (float) $p->base_price,
            'default_room_type' => $p->default_room_type,
            'status' => $p->status,
            'banner_url' => $p->banner_path ? asset('storage/' . $p->banner_path) : null,
        ]);

        return $this->ok($items);
    }

    public function packageShow(Package $package): JsonResponse
    {
        $package->load(['equipments.equipmentItem']);

        return $this->ok([
            'package' => array_merge($package->toArray(), [
                'banner_url' => $package->banner_path ? asset('storage/' . $package->banner_path) : null,
            ]),
        ]);
    }

    public function equipment(Request $request): JsonResponse
    {
        $q = EquipmentItem::orderBy('code');
        if ($request->filled('item_type')) {
            $q->where('item_type', (string) $request->query('item_type'));
        }
        if ($request->filled('gender')) {
            $g = (string) $request->query('gender');
            $q->whereIn('target_gender', ['all', $g]);
        }

        return $this->ok($q->get());
    }

    public function equipmentShow(EquipmentItem $equipment): JsonResponse
    {
        $equipment->load(['stockMovements' => fn ($q) => $q->latest()->limit(30)]);

        return $this->ok($equipment);
    }

    public function suppliers(): JsonResponse
    {
        return $this->ok(Supplier::orderBy('name')->get());
    }

    public function paymentMethods(): JsonResponse
    {
        return $this->ok(PaymentMethod::with('coa:id,code,name')->where('is_active', true)->orderBy('name')->get());
    }

    public function expenseTypes(): JsonResponse
    {
        return $this->ok(ExpenseType::with('coa:id,code,name')->where('is_active', true)->orderBy('name')->get());
    }

    public function coa(): JsonResponse
    {
        return $this->ok(ChartOfAccount::orderBy('code')->get());
    }

    public function immigrationOffices(): JsonResponse
    {
        return $this->ok(ImmigrationOffice::orderBy('id')->get());
    }
}

