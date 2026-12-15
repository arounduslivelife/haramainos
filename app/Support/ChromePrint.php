<?php

namespace App\Support;

use Illuminate\Http\Response;

class ChromePrint
{
    /**
     * Render view HTML cetak dengan toolbar Chrome Print (Cetak / Save as PDF) & CSS @page.
     */
    public static function render(
        string $view,
        array $data,
        string $title,
        string $paperSize = 'A4',
        string $orientation = 'portrait',
        bool $autoPrint = true
    ): Response {
        $html = view($view, $data)->render();
        $safeTitle = e($title);

        $printCss = <<<CSS
<style id="chrome-print-helper">
@page { size: {$paperSize} {$orientation}; }
@media print {
    .no-print { display: none !important; }
    html, body {
        background: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
@media screen {
    body {
        padding-top: 62px !important;
    }
    .chrome-print-bar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 99999;
        height: 48px;
        background: #0f172a;
        color: #f8fafc;
        border-bottom: 1px solid #334155;
        padding: 0 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
        font-size: 13px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.2);
    }
    .chrome-print-title {
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .chrome-print-hint {
        font-size: 11px;
        color: #94a3b8;
        margin-left: 8px;
        font-weight: 400;
    }
    .chrome-print-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .chrome-print-btn {
        border: 0;
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .chrome-print-btn-primary {
        background: #059669;
        color: #ffffff;
    }
    .chrome-print-btn-primary:hover {
        background: #047857;
    }
    .chrome-print-btn-close {
        background: #334155;
        color: #e2e8f0;
    }
    .chrome-print-btn-close:hover {
        background: #475569;
    }
}
</style>
CSS;

        $toolbarHtml = <<<HTML
<div class="no-print chrome-print-bar">
    <div class="chrome-print-title">
        {$safeTitle}
        <span class="chrome-print-hint">Pilih "Save as PDF" atau Printer di dialog Chrome</span>
    </div>
    <div class="chrome-print-actions">
        <button type="button" class="chrome-print-btn chrome-print-btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="chrome-print-btn chrome-print-btn-close" onclick="window.close(); if (history.length > 1) history.back();">Tutup</button>
    </div>
</div>
HTML;

        $autoScript = $autoPrint
            ? "<script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 250); });</script>"
            : '';

        if (preg_match('/<title>.*?<\/title>/is', $html)) {
            $html = preg_replace('/<title>.*?<\/title>/is', "<title>{$safeTitle}</title>", $html, 1);
        } else {
            $printCss = "<title>{$safeTitle}</title>\n" . $printCss;
        }

        $html = preg_replace('/<\/head>/i', $printCss . "\n</head>", $html, 1);
        $html = preg_replace('/(<body[^>]*>)/i', '$1' . "\n" . $toolbarHtml, $html, 1);
        $html = preg_replace('/<\/body>/i', $autoScript . "\n</body>", $html, 1);

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Resolve URL publik aset storage untuk HTML cetak di Chrome (mendukung PNG, JPG, SVG).
     */
    public static function storageAssetUrl(?string $relPath): ?string
    {
        if (! $relPath) {
            return null;
        }

        $abs = storage_path('app/public/' . $relPath);

        return file_exists($abs) ? asset('storage/' . $relPath) : null;
    }
}

