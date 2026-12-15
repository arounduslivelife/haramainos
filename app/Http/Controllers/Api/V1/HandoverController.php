<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\EquipmentHandover;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HandoverController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = EquipmentHandover::with(['registration.pilgrim', 'registration.package', 'officer', 'items.equipmentItem'])
            ->latest('handover_date')
            ->latest('id');

        if ($request->filled('registration_id')) {
            $query->where('registration_id', (int) $request->query('registration_id'));
        }

        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(fn (EquipmentHandover $h) => [
            'id' => $h->id,
            'handover_no' => $h->handover_no,
            'handover_date' => $h->handover_date?->format('Y-m-d'),
            'pilgrim_name' => $h->registration?->pilgrim?->full_name,
            'package_name' => $h->registration?->package?->name,
            'officer_name' => $h->officer?->name,
            'photo_url' => $h->photo_path ? asset('storage/' . $h->photo_path) : null,
            'items_count' => $h->items->count(),
            'print_url' => route('print.handover', $h),
        ]);

        return $this->paginated($paginator, $items);
    }

    public function show(EquipmentHandover $handover): JsonResponse
    {
        $handover->load(['registration.pilgrim', 'registration.package', 'officer', 'items.equipmentItem']);

        return $this->ok([
            'handover' => array_merge($handover->toArray(), [
                'photo_url' => $handover->photo_path ? asset('storage/' . $handover->photo_path) : null,
                'print_url' => route('print.handover', $handover),
            ]),
        ]);
    }
}

