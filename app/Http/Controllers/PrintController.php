<?php

namespace App\Http\Controllers;

use App\Models\EquipmentHandover;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Support\ChromePrint;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrintController extends Controller
{
    protected function travelProfile(): array
    {
        $logoUrl = ChromePrint::storageAssetUrl(Setting::getValue('travel_logo_path', ''));
        $headerUrl = ChromePrint::storageAssetUrl(Setting::getValue('travel_header_image_path', ''));
        $footerUrl = ChromePrint::storageAssetUrl(Setting::getValue('travel_footer_image_path', ''));

        return [
            'name' => Setting::getValue('travel_name', 'HaramainOS Travel'),
            'address' => Setting::getValue('travel_address', 'Indonesia'),
            'city' => Setting::getValue('travel_city', ''),
            'phone' => Setting::getValue('travel_phone', '-'),
            'email' => Setting::getValue('travel_email', '-'),
            'ppiu' => Setting::getValue('travel_ppiu', ''),
            'website' => Setting::getValue('travel_website', ''),
            'brand_color' => Setting::getValue('travel_brand_color', '#065f46') ?: '#065f46',
            'logo_abs_path' => $logoUrl,
            'header_abs_path' => $headerUrl,
            'footer_abs_path' => $footerUrl,
        ];
    }

    public function registration(Registration $registration): Response
    {
        $registration->load(['pilgrim.activePassport', 'package', 'passport', 'registrar', 'equipments.equipmentItem']);
        $travel = $this->travelProfile();
        $healthQuestions = Registration::healthQuestions();
        $healthAnswers = $registration->resolvedHealthDeclaration();

        ActivityLogger::log(
            action: 'print',
            module: 'registrations',
            description: "Mencetak Formulir Pendaftaran & Surat Pernyataan Kesehatan {$registration->registration_no} ({$registration->pilgrim->full_name}).",
            subject: $registration
        );

        return ChromePrint::render(
            'print.registration',
            compact('registration', 'travel', 'healthQuestions', 'healthAnswers'),
            "Formulir-{$registration->registration_no}",
            'A4',
            'portrait'
        );
    }

    public function payment(Payment $payment): Response
    {
        $payment->load([
            'registration.pilgrim',
            'registration.package',
            'items.pilgrim',
            'items.registration.package',
            'paymentMethod',
            'receiver',
        ]);
        $travel = $this->travelProfile();
        $isDp = $payment->payment_type === 'dp';
        $isSavings = $payment->payment_type === 'savings';
        $docTitle = $isDp
            ? 'BUKTI PEMBAYARAN DP (UANG MUKA)'
            : ($isSavings ? 'KWITANSI SETORAN TABUNGAN UMROH' : 'KWITANSI PEMBAYARAN');

        $payerLabel = $payment->payer_name ?: ($payment->registration?->pilgrim?->full_name ?? 'Pembayar');

        ActivityLogger::log(
            action: 'print',
            module: 'payments',
            description: "Mencetak {$docTitle} nomor {$payment->receipt_no} (Pembayar: {$payerLabel}).",
            subject: $payment
        );

        $paper = $payment->items->count() > 2 ? ['A4', 'portrait'] : ['A5', 'landscape'];

        return ChromePrint::render(
            'print.payment',
            compact('payment', 'travel', 'docTitle', 'isDp', 'payerLabel'),
            $payment->receipt_no,
            $paper[0],
            $paper[1]
        );
    }

    public function sharedPayment(\Illuminate\Http\Request $request, Payment $payment): Response
    {
        $expectedToken = \App\Support\Format::paymentShareToken($payment->id, (string) $payment->receipt_no);
        $givenToken = (string) $request->query('token', '');

        if (! ($givenToken !== '' && hash_equals($expectedToken, $givenToken)) && ! $request->hasValidSignature()) {
            abort(403, 'Tautan kwitansi tidak valid.');
        }

        $payment->load([
            'registration.pilgrim',
            'registration.package',
            'items.pilgrim',
            'items.registration.package',
            'paymentMethod',
            'receiver',
        ]);
        $travel = $this->travelProfile();
        $isDp = $payment->payment_type === 'dp';
        $isSavings = $payment->payment_type === 'savings';
        $docTitle = $isDp
            ? 'BUKTI PEMBAYARAN DP (UANG MUKA)'
            : ($isSavings ? 'KWITANSI SETORAN TABUNGAN UMROH' : 'KWITANSI PEMBAYARAN');
        $payerLabel = $payment->payer_name ?: ($payment->registration?->pilgrim?->full_name ?? 'Pembayar');
        $paper = $payment->items->count() > 2 ? ['A4', 'portrait'] : ['A5', 'landscape'];

        return ChromePrint::render(
            'print.payment',
            compact('payment', 'travel', 'docTitle', 'isDp', 'payerLabel'),
            $payment->receipt_no,
            $paper[0],
            $paper[1],
            false
        );
    }

    public function handover(EquipmentHandover $handover): Response
    {
        $handover->load(['registration.pilgrim', 'registration.package', 'officer', 'items.equipmentItem']);
        $travel = $this->travelProfile();

        // Embed handover photo as base64 data URI for reliable DomPDF rendering
        $photoDataUri = null;
        if ($handover->photo_path) {
            $fullPath = storage_path('app/public/' . $handover->photo_path);
            if (file_exists($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/jpeg';
                $photoDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
            }
        }

        ActivityLogger::log(
            action: 'print',
            module: 'handovers',
            description: "Mencetak Bukti Serah Terima Perlengkapan {$handover->handover_no} ({$handover->registration->pilgrim->full_name}).",
            subject: $handover
        );

        return ChromePrint::render(
            'print.handover',
            compact('handover', 'travel', 'photoDataUri'),
            $handover->handover_no,
            'A4',
            'portrait'
        );
    }

    public function manifestPdf(Package $package): Response
    {
        $registrations = $package->registrations()
            ->with(['pilgrim', 'passport'])
            ->orderBy('id')
            ->get();

        $travel = $this->travelProfile();

        ActivityLogger::log(
            action: 'print',
            module: 'manifest',
            description: "Mencetak Manifest PDF untuk paket {$package->code} - {$package->name} ({$registrations->count()} jemaah).",
            subject: $package
        );

        return ChromePrint::render(
            'print.manifest',
            compact('package', 'registrations', 'travel'),
            "Manifest-{$package->code}",
            'A4',
            'landscape'
        );
    }

    public function manifestCsv(Package $package): StreamedResponse
    {
        $registrations = $package->registrations()
            ->with(['pilgrim', 'passport'])
            ->orderBy('id')
            ->get();

        ActivityLogger::log(
            action: 'export',
            module: 'manifest',
            description: "Meng-export Manifest Excel/CSV untuk paket {$package->code} - {$package->name} ({$registrations->count()} jemaah).",
            subject: $package
        );

        $filename = "Manifest-{$package->code}-" . date('Ymd') . '.csv';

        return response()->streamDownload(function () use ($registrations) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'No',
                'No. Registrasi',
                'Nama Lengkap',
                'NIK',
                'No. KK',
                'L/P',
                'Tempat Lahir',
                'Tanggal Lahir',
                'No. Paspor',
                'Berlaku Paspor',
                'Tipe Kamar',
                'Mahrom',
                'Kursi Roda',
                'No. HP',
                'Total Tagihan',
                'Total Bayar',
                'Sisa Bayar',
                'Status Bayar',
            ]);

            foreach ($registrations as $idx => $reg) {
                $p = $reg->pilgrim;
                fputcsv($handle, [
                    $idx + 1,
                    $reg->registration_no,
                    $p->full_name,
                    "'{$p->nik}",
                    $p->no_kk ? "'{$p->no_kk}" : '-',
                    $p->gender,
                    $p->birth_place ?? '-',
                    $p->birth_date?->format('Y-m-d') ?? '-',
                    $reg->passport?->passport_number ?? '-',
                    $reg->passport?->expiry_date?->format('Y-m-d') ?? '-',
                    $reg->room_type,
                    $reg->mahrom_name ? ($reg->mahrom_name . ($reg->mahrom_relation ? " ({$reg->mahrom_relation})" : '')) : '-',
                    $reg->needs_wheelchair ? 'YA' : 'TIDAK',
                    $p->phone ?? '-',
                    (int) $reg->total_price,
                    (int) $reg->total_paid,
                    (int) $reg->remaining_balance,
                    strtoupper($reg->payment_status),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

