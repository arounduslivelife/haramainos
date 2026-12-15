<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OcrController extends Controller
{
    public const DAILY_LIMIT = 100;

    public function scan(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'max:5120'],
            'doc_type' => ['required', 'in:ktp,passport'],
        ]);

        if (Setting::getValue('ai_ocr_enabled', '0') !== '1') {
            return response()->json(['use_local' => true, 'reason' => 'disabled']);
        }

        $apiKey = trim((string) Setting::getValue('gemini_api_key', ''));
        if ($apiKey === '') {
            return response()->json(['use_local' => true, 'reason' => 'no_key']);
        }

        // Cek & reset kuota harian (maks 100 scan / hari)
        $today = now()->toDateString();
        $usageDate = Setting::getValue('ai_ocr_usage_date', '');
        $usageCount = ($usageDate === $today) ? (int) Setting::getValue('ai_ocr_usage_count', '0') : 0;

        if ($usageCount >= self::DAILY_LIMIT) {
            return response()->json([
                'use_local' => true,
                'limit_reached' => true,
                'reason' => 'Batas harian AI OCR (' . self::DAILY_LIMIT . ' scan/hari) tercapai, beralih ke OCR lokal.',
            ]);
        }

        $file = $request->file('image');
        $mime = $file->getMimeType() ?: 'image/jpeg';
        $base64 = base64_encode(file_get_contents($file->getRealPath()));
        $docType = $request->input('doc_type');

        $prompt = $docType === 'ktp'
            ? 'Ekstrak data e-KTP Indonesia dari gambar ini ke JSON valid tanpa markdown. Gunakan format tanggal lahir YYYY-MM-DD, gender "L" (Laki-laki) atau "P" (Perempuan), dan semua teks huruf kapital rapi. Field: nik (16 digit angka saja), full_name, birth_place, birth_date, gender, address (Jalan + RT/RW + Kel/Desa + Kecamatan). Jika tidak terbaca isi string kosong "".'
            : 'Ekstrak data paspor Indonesia (utamakan membaca MRZ & biodata) dari gambar ini ke JSON valid tanpa markdown. Format tanggal YYYY-MM-DD. Field: passport_number (uppercase tanpa spasi), passport_name (nama lengkap tercetak di paspor uppercase), issuing_office, issue_date, expiry_date. Jika tidak terbaca isi string kosong "".';

        try {
            $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key=' . urlencode($apiKey);
            $http = Http::timeout(25);
            if (app()->isLocal()) {
                $http = $http->withoutVerifying();
            }

            $response = $http->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            [
                                'inline_data' => [
                                    'mime_type' => $mime,
                                    'data' => $base64,
                                ],
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.1,
                ],
            ]);

            if (! $response->successful()) {
                Log::warning('Gemini OCR API failed', ['status' => $response->status(), 'body' => substr($response->body(), 0, 400)]);

                return response()->json([
                    'use_local' => true,
                    'reason' => 'Gemini API error (' . $response->status() . '), beralih ke OCR lokal.',
                ]);
            }

            $text = data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            $text = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim((string) $text));
            $parsed = json_decode((string) $text, true);

            if (! is_array($parsed)) {
                return response()->json([
                    'use_local' => true,
                    'reason' => 'Format respons AI tidak valid, beralih ke OCR lokal.',
                ]);
            }

            // Tambah hitungan pemakaian harian
            $newCount = $usageCount + 1;
            Setting::setValue('ai_ocr_usage_date', $today);
            Setting::setValue('ai_ocr_usage_count', (string) $newCount);

            ActivityLogger::log(
                action: 'ocr',
                module: 'ocr_ai',
                description: "Scan OCR AI ({$docType}) menggunakan Gemini ({$newCount}/" . self::DAILY_LIMIT . ' hari ini).'
            );

            return response()->json([
                'use_local' => false,
                'provider' => 'gemini',
                'usage_today' => $newCount,
                'daily_limit' => self::DAILY_LIMIT,
                'parsed' => $parsed,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gemini OCR exception', ['error' => $e->getMessage()]);

            return response()->json([
                'use_local' => true,
                'reason' => 'Koneksi AI gagal, beralih ke OCR lokal.',
            ]);
        }
    }
}

