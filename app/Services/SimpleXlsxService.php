<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class SimpleXlsxService
{
    /**
     * Bangun file .xlsx valid (OOXML) secara native memakai ZipArchive tanpa dependensi eksternal.
     * Semua sel ditulis sebagai inlineStr agar NIK/No. KK 16 digit tidak berubah menjadi notasi ilmiah di Excel.
     *
     * @param array<int, string> $headers
     * @param array<int, array<int, string|int|float|null>> $rows
     * @return string Binary isi file .xlsx
     */
    public function buildXlsx(array $headers, array $rows, string $sheetName = 'Data Historis'): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip tidak tersedia di server.');
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'hrm_xlsx_');
        if ($tmpPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk template Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('Gagal membuka arsip XLSX.');
        }

        $safeSheetName = htmlspecialchars(mb_substr($sheetName, 0, 31), ENT_XML1, 'UTF-8');

        $zip->addFromString('[Content_Types].xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML);

        $zip->addFromString('_rels/.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML);

        $zip->addFromString('xl/workbook.xml', <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="{$safeSheetName}" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML);

        $zip->addFromString('xl/_rels/workbook.xml.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML);

        // Style 0 = normal, Style 1 = header hijau emerald teks putih tebal
        $zip->addFromString('xl/styles.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="10"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF065F46"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFCBD5E1"/></left>
      <right style="thin"><color rgb="FFCBD5E1"/></right>
      <top style="thin"><color rgb="FFCBD5E1"/></top>
      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="2">
    <xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>
    <xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>
  </cellXfs>
</styleSheet>
XML);

        $colCount = count($headers);
        $colsXml = '<cols>';
        for ($i = 1; $i <= $colCount; $i++) {
            $width = in_array($headers[$i - 1], ['alamat', 'nama_lengkap', 'nama_paket'], true) ? 26 : 19;
            $colsXml .= "<col min=\"{$i}\" max=\"{$i}\" width=\"{$width}\" customWidth=\"1\"/>";
        }
        $colsXml .= '</cols>';

        $sheetRowsXml = $this->buildRowXml(1, $headers, 1);
        $rowNum = 2;
        foreach ($rows as $r) {
            $sheetRowsXml .= $this->buildRowXml($rowNum, $r, 0);
            $rowNum++;
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  {$colsXml}
  <sheetData>{$sheetRowsXml}</sheetData>
</worksheet>
XML);

        $zip->close();
        $binary = file_get_contents($tmpPath);
        @unlink($tmpPath);

        if ($binary === false) {
            throw new RuntimeException('Gagal membaca hasil file XLSX.');
        }

        return $binary;
    }

    /**
     * Baca seluruh baris mentah (0-indexed column => string value) tanpa mengasumsikan header di baris 1.
     *
     * @return array<int, array<int, string>>
     */
    public function parseRawRows(string $filePath): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip tidak tersedia di server.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File Excel (.xlsx / .xlsm) tidak valid atau rusak.');
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Worksheet pertama (sheet1.xml) tidak ditemukan di dalam file Excel.');
        }

        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false || ! isset($xml->sheetData)) {
            throw new RuntimeException('Format isi file Excel tidak dapat dibaca.');
        }

        $rawRows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowCells = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $colLetters = preg_replace('/[^A-Z]/i', '', $ref);
                $colIdx = $this->colLettersToIndex($colLetters);
                $type = (string) $cell['t'];

                $val = '';
                if ($type === 's') {
                    $idx = (int) $cell->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                    if ($val === '' && isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            $val .= (string) $run->t;
                        }
                    }
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                $rowCells[$colIdx] = trim($val);
            }
            if (! empty($rowCells)) {
                $rawRows[] = $rowCells;
            }
        }

        return $rawRows;
    }

    /**
     * Baca baris pertama sebagai header, lalu kembalikan baris data sebagai array asosiatif.
     *
     * @return array<int, array<string, string>>
     */
    public function parseXlsx(string $filePath): array
    {
        $rawRows = $this->parseRawRows($filePath);

        if (count($rawRows) < 2) {
            return [];
        }

        $headerRow = $rawRows[0];
        $headers = [];
        foreach ($headerRow as $colIdx => $hName) {
            $key = strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim($hName)));
            $key = trim($key, '_');
            if ($key !== '') {
                $headers[$colIdx] = $key;
            }
        }

        $result = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $assoc = [];
            $hasAnyValue = false;
            foreach ($headers as $colIdx => $key) {
                $val = $rawRows[$i][$colIdx] ?? '';
                if ($val !== '') {
                    $hasAnyValue = true;
                }
                $assoc[$key] = $val;
            }
            if ($hasAnyValue) {
                $result[] = $assoc;
            }
        }

        return $result;
    }

    /**
     * Konversi nilai tanggal dari Excel (baik string YYYY-MM-DD / DD-MM-YYYY maupun serial number Excel).
     */
    public function parseExcelDate(?string $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '' || $val === '-') {
            return null;
        }

        // Serial tanggal numerik Excel (misal 45678)
        if (is_numeric($val) && (float) $val > 1000 && (float) $val < 100000) {
            $unix = (int) round(((float) $val - 25569) * 86400);

            return gmdate('Y-m-d', $unix);
        }

        // Format DD/MM/YYYY atau DD-MM-YYYY
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        try {
            return \Carbon\Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<int, string|int|float|null> $cells
     */
    protected function buildRowXml(int $rowNum, array $cells, int $styleIdx): string
    {
        $xml = "<row r=\"{$rowNum}\">";
        foreach (array_values($cells) as $idx => $val) {
            $col = $this->indexToColLetters($idx);
            $safe = htmlspecialchars((string) ($val ?? ''), ENT_XML1, 'UTF-8');
            $xml .= "<c r=\"{$col}{$rowNum}\" t=\"inlineStr\" s=\"{$styleIdx}\"><is><t>{$safe}</t></is></c>";
        }
        $xml .= '</row>';

        return $xml;
    }

    protected function indexToColLetters(int $index): string
    {
        $letters = '';
        $index++;
        while ($index > 0) {
            $rem = ($index - 1) % 26;
            $letters = chr(65 + $rem) . $letters;
            $index = (int) (($index - 1) / 26);
        }

        return $letters;
    }

    protected function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }
}

