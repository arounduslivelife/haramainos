<?php

namespace App\Support;

class Format
{
    public static function rupiah(float|int|string|null $amount, bool $withPrefix = true): string
    {
        $value = (float) ($amount ?? 0);
        $formatted = number_format($value, 0, ',', '.');

        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }

    public static function parseRupiah(float|int|string|null $input): float
    {
        if (is_null($input) || $input === '') {
            return 0.0;
        }

        if (is_int($input) || is_float($input)) {
            return (float) $input;
        }

        $clean = preg_replace('/[^0-9,-]/', '', $input);
        $clean = str_replace(',', '.', (string) $clean);

        return (float) $clean;
    }

    public static function terbilang(float|int|string|null $amount): string
    {
        $num = (int) round(abs((float) ($amount ?? 0)));
        if ($num === 0) {
            return 'Nol Rupiah';
        }

        $words = trim(self::terbilangRaw($num));

        return ucfirst(preg_replace('/\s+/', ' ', $words) . ' Rupiah');
    }

    protected static function terbilangRaw(int $n): string
    {
        $units = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($n < 12) {
            return $units[$n];
        }
        if ($n < 20) {
            return self::terbilangRaw($n - 10) . ' belas';
        }
        if ($n < 100) {
            return self::terbilangRaw((int) ($n / 10)) . ' puluh ' . self::terbilangRaw($n % 10);
        }
        if ($n < 200) {
            return 'seratus ' . self::terbilangRaw($n - 100);
        }
        if ($n < 1000) {
            return self::terbilangRaw((int) ($n / 100)) . ' ratus ' . self::terbilangRaw($n % 100);
        }
        if ($n < 2000) {
            return 'seribu ' . self::terbilangRaw($n - 1000);
        }
        if ($n < 1000000) {
            return self::terbilangRaw((int) ($n / 1000)) . ' ribu ' . self::terbilangRaw($n % 1000);
        }
        if ($n < 1000000000) {
            return self::terbilangRaw((int) ($n / 1000000)) . ' juta ' . self::terbilangRaw($n % 1000000);
        }
        if ($n < 1000000000000) {
            return self::terbilangRaw((int) ($n / 1000000000)) . ' miliar ' . self::terbilangRaw($n % 1000000000);
        }

        return self::terbilangRaw((int) ($n / 1000000000000)) . ' triliun ' . self::terbilangRaw($n % 1000000000000);
    }

    public static function paymentTypeLabel(?string $type): string
    {
        return match ($type) {
            'dp' => 'DP (Uang Muka)',
            'installment' => 'Cicilan',
            'full' => 'Pelunasan',
            'savings' => 'Setoran Tabungan',
            'multi' => 'Multi-Jemaah (Paket / Tabungan)',
            default => ucfirst((string) ($type ?: 'Pembayaran')),
        };
    }

    public static function whatsappPhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Token HMAC deterministik untuk tautan publik PDF kwitansi (tahan terhadap perbedaan http/https/proxy/subdirectory).
     */
    public static function paymentShareToken(int $paymentId, string $receiptNo): string
    {
        return substr(hash_hmac('sha256', $paymentId . '|' . $receiptNo, (string) config('app.key')), 0, 32);
    }
}
