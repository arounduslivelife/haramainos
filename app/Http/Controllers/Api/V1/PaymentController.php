<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Payment;
use App\Models\Setting;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['registration.pilgrim', 'registration.package', 'items.pilgrim', 'items.registration.package', 'paymentMethod'])
            ->latest('payment_date')
            ->latest('id');

        if ($request->filled('search')) {
            $s = trim((string) $request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('receipt_no', 'like', "%{$s}%")
                    ->orWhere('payer_name', 'like', "%{$s}%")
                    ->orWhereHas('registration.pilgrim', fn ($pq) => $pq->where('full_name', 'like', "%{$s}%"));
            });
        }

        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(fn (Payment $p) => $this->formatPayment($p));

        return $this->paginated($paginator, $items);
    }

    public function show(Payment $payment): JsonResponse
    {
        $payment->load(['registration.pilgrim', 'registration.package', 'items.pilgrim', 'items.registration.package', 'paymentMethod', 'receiver']);

        return $this->ok($this->formatPayment($payment, true));
    }

    public function shareLink(Payment $payment): JsonResponse
    {
        $payment->load(['registration.pilgrim', 'items.pilgrim']);
        $payer = $payment->payer_name ?: ($payment->registration?->pilgrim?->full_name ?? '-');
        $typeLabel = Format::paymentTypeLabel($payment->payment_type);
        $firstPhone = $payment->items->first()?->pilgrim?->phone ?? $payment->registration?->pilgrim?->phone ?? '';
        $waNumber = Format::whatsappPhone($firstPhone);
        $token = Format::paymentShareToken($payment->id, (string) $payment->receipt_no);
        $shareUrl = route('share.payment', ['payment' => $payment->id, 'token' => $token]);
        $travelName = Setting::getValue('travel_name', 'HaramainOS');

        $message = implode("\n", [
            "*KWITANSI PEMBAYARAN — {$travelName}*",
            "No: {$payment->receipt_no}",
            "Tanggal: {$payment->payment_date?->format('d/m/Y')}",
            "Diterima dari: {$payer}",
            "Jenis: {$typeLabel}",
            "Total: *" . Format::rupiah($payment->amount) . "*",
            "Terbilang: _" . Format::terbilang($payment->amount) . "_",
            "",
            "Lihat / Simpan PDF Kwitansi:",
            $shareUrl,
        ]);

        return $this->ok([
            'receipt_no' => $payment->receipt_no,
            'share_url' => $shareUrl,
            'whatsapp_number' => $waNumber,
            'whatsapp_url' => 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($message),
            'message' => $message,
        ]);
    }

    protected function formatPayment(Payment $p, bool $withItems = false): array
    {
        $token = Format::paymentShareToken($p->id, (string) $p->receipt_no);
        $data = [
            'id' => $p->id,
            'receipt_no' => $p->receipt_no,
            'payment_date' => $p->payment_date?->format('Y-m-d'),
            'payer_name' => $p->payer_name ?: ($p->registration?->pilgrim?->full_name ?? '-'),
            'payment_type' => $p->payment_type,
            'payment_type_label' => Format::paymentTypeLabel($p->payment_type),
            'payment_method' => $p->paymentMethod?->name,
            'amount' => (float) $p->amount,
            'amount_fmt' => Format::rupiah($p->amount),
            'terbilang' => Format::terbilang($p->amount),
            'notes' => $p->notes,
            'share_url' => route('share.payment', ['payment' => $p->id, 'token' => $token]),
            'print_url' => route('print.payment', $p),
        ];

        if ($withItems) {
            $data['items'] = $p->items->map(fn ($it) => [
                'pilgrim_id' => $it->pilgrim_id,
                'pilgrim_name' => $it->pilgrim?->full_name,
                'allocation_type' => $it->allocation_type,
                'registration_id' => $it->registration_id,
                'package_name' => $it->registration?->package?->name,
                'amount' => (float) $it->amount,
                'amount_fmt' => Format::rupiah($it->amount),
            ])->values();
        }

        return $data;
    }
}

