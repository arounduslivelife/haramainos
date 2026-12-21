<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\ImmigrationOffice;
use App\Models\Package;
use App\Models\Registration;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Support\ChromePrint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationalPrintController extends Controller
{
    protected function travelProfile(): array
    {
        $logoAbs = ChromePrint::storageAssetUrl(Setting::getValue('travel_logo_path', ''));
        $headerAbs = ChromePrint::storageAssetUrl(Setting::getValue('travel_header_image_path', ''));
        $footerAbs = ChromePrint::storageAssetUrl(Setting::getValue('travel_footer_image_path', ''));

        return [
            'name' => Setting::getValue('travel_name', 'HaramainOS Travel'),
            'tagline' => Setting::getValue('travel_tagline', 'Penyelenggara Perjalanan Ibadah Umrah & Haji'),
            'address' => Setting::getValue('travel_address', 'Indonesia'),
            'phone' => Setting::getValue('travel_phone', '-'),
            'email' => Setting::getValue('travel_email', '-'),
            'ppiu' => Setting::getValue('travel_ppiu', ''),
            'website' => Setting::getValue('travel_website', ''),
            'social' => Setting::getValue('travel_social', ''),
            'brand_color' => Setting::getValue('travel_brand_color', '#065f46') ?: '#065f46',
            'logo_abs_path' => $logoAbs,
            'header_abs_path' => $headerAbs,
            'footer_abs_path' => $footerAbs,
            'city' => Setting::getValue('travel_city', 'Indonesia'),
            'director_name' => Setting::getValue('travel_director_name', ''),
            'director_title' => Setting::getValue('travel_director_title', 'Direktur Utama'),
            'kemenag_office' => Setting::getValue('travel_kemenag_office', ''),
            'proxy_name' => Setting::getValue('proxy_receiver_name', ''),
            'proxy_birth' => Setting::getValue('proxy_receiver_birth', ''),
            'proxy_address' => Setting::getValue('proxy_receiver_address', ''),
            'proxy_nik' => Setting::getValue('proxy_receiver_nik', ''),
        ];
    }

    protected function packageRegistrations(Package $package, ?int $singleRegistrationId = null, bool $onlyEasyBatch = false)
    {
        $query = Registration::with([
            'package',
            'pilgrim.activePassport',
            'passport',
            'equipments.equipmentItem',
        ])
            ->where('package_id', $package->id)
            ->whereIn('status', ['active', 'departed']);

        if ($singleRegistrationId) {
            $query->where('id', $singleRegistrationId);
        } elseif ($onlyEasyBatch) {
            $batchQuery = (clone $query)->where('easy_passport_batch', true);
            if ($batchQuery->exists()) {
                $query = $batchQuery;
            }
        }

        return $query->get()
            ->sortBy(function (Registration $reg) {
                $kk = $reg->pilgrim?->no_kk ?: 'ZZZZZZZZZZZZZZZZ';
                $name = mb_strtoupper((string) $reg->pilgrim?->full_name);

                return $kk . '|' . $name;
            })
            ->values();
    }

    protected function airlineTitle($pilgrim): string
    {
        $age = $pilgrim->age;
        if (! is_null($age) && $age < 2) {
            return 'INF';
        }
        if ($pilgrim->gender === 'L') {
            return (! is_null($age) && $age < 12) ? 'MSTR' : 'MR';
        }
        if (! is_null($age) && $age < 12) {
            return 'MISS';
        }

        return ($pilgrim->marital_status === 'BELUM MENIKAH') ? 'MISS' : 'MRS';
    }

    protected function siskopatuhTitle($pilgrim): string
    {
        if ($pilgrim->gender === 'L') {
            return 'TUAN';
        }

        return ($pilgrim->marital_status === 'BELUM MENIKAH') ? 'NONA' : 'NYONYA';
    }

    /**
     * Export langsung ke file .XLSM (atau .XLSX) asli dari portal SISKOPATUH Kemenhaj
     * tanpa merusak makro VBA (vbaProject.bin), Sheet2, PropKab, maupun validasi bawaan.
     */
    public function siskopatuhXlsm(Package $package): BinaryFileResponse|RedirectResponse
    {
        $tplRel = Setting::getValue('siskopatuh_template_path', '');
        $tplAbs = $tplRel ? storage_path('app/public/' . $tplRel) : null;

        if (! $tplAbs || ! file_exists($tplAbs)) {
            return redirect()->route('settings.index')
                ->with('error', 'Template .xlsm SISKOPATUH belum diunggah. Silakan upload file template .xlsm kosong dari portal Kemenhaj di bawah ini terlebih dahulu.');
        }

        if (! class_exists(\ZipArchive::class)) {
            return back()->with('error', 'Ekstensi PHP ZipArchive tidak tersedia di server. Gunakan export CSV.');
        }

        $registrations = $this->packageRegistrations($package);
        $ext = strtolower(pathinfo($tplAbs, PATHINFO_EXTENSION)) ?: 'xlsm';
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'siskopatuh_' . $package->id . '_' . uniqid() . '.' . $ext;
        copy($tplAbs, $tmpPath);

        $zip = new \ZipArchive();
        if ($zip->open($tmpPath) !== true) {
            @unlink($tmpPath);

            return back()->with('error', 'Gagal membuka file template .xlsm. Pastikan file tidak rusak atau terkunci password.');
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (! $sheetXml) {
            $zip->close();
            @unlink($tmpPath);

            return back()->with('error', 'Struktur sheet1.xml tidak ditemukan di dalam template .xlsm.');
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->loadXML($sheetXml);
        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $sheetData = $dom->getElementsByTagNameNS($ns, 'sheetData')->item(0);

        if (! $sheetData) {
            $zip->close();
            @unlink($tmpPath);

            return back()->with('error', 'Tag sheetData tidak ditemukan pada sheet1.xml.');
        }

        // Ambil style kolom dari baris 2 (jika ada) agar format tanggal Excel tetap sesuai template asli
        $colStyles = [];
        $rowsToRemove = [];
        foreach ($sheetData->getElementsByTagNameNS($ns, 'row') as $rowEl) {
            $rNum = (int) $rowEl->getAttribute('r');
            if ($rNum === 2) {
                foreach ($rowEl->getElementsByTagNameNS($ns, 'c') as $cEl) {
                    $col = preg_replace('/\d+/', '', $cEl->getAttribute('r'));
                    if ($cEl->hasAttribute('s')) {
                        $colStyles[$col] = $cEl->getAttribute('s');
                    }
                }
            }
            if ($rNum >= 2) {
                $rowsToRemove[] = $rowEl;
            }
        }

        foreach ($rowsToRemove as $rm) {
            $sheetData->removeChild($rm);
        }

        $toExcelDate = static function (?\Carbon\CarbonInterface $date): ?int {
            if (! $date) {
                return null;
            }
            $utc = gmmktime(0, 0, 0, (int) $date->format('m'), (int) $date->format('d'), (int) $date->format('Y'));

            return (int) floor(($utc / 86400) + 25569);
        };

        $rowIndex = 2;
        foreach ($registrations as $reg) {
            $p = $reg->pilgrim;
            $pp = $reg->passport ?? $p->activePassport;

            $values = [
                'A' => ['text', $this->siskopatuhTitle($p)],
                'B' => ['text', mb_strtoupper((string) $p->full_name)],
                'C' => ['text', mb_strtoupper((string) ($p->father_name ?? ''))],
                'D' => ['text', 'NIK'],
                'E' => ['text', (string) $p->nik],
                'F' => ['text', mb_strtoupper((string) ($pp?->passport_name ?: $p->full_name))],
                'G' => ['text', (string) ($pp?->passport_number ?? '')],
                'H' => ['date', $toExcelDate($pp?->issue_date)],
                'I' => ['text', mb_strtoupper((string) ($pp?->issuing_office ?? ''))],
                'J' => ['text', mb_strtoupper((string) ($p->birth_place ?? ''))],
                'K' => ['date', $toExcelDate($p->birth_date)],
                'L' => ['text', mb_strtoupper((string) ($p->address ?? ''))],
                'M' => ['text', mb_strtoupper((string) ($p->province ?? ''))],
                'N' => ['text', mb_strtoupper((string) ($p->city ?? ''))],
                'O' => ['text', mb_strtoupper((string) ($p->district ?? ''))],
                'P' => ['text', mb_strtoupper((string) ($p->village ?? ''))],
                'Q' => ['text', (string) ($p->home_phone ?? '')],
                'R' => ['text', (string) ($p->phone ?? '')],
                'S' => ['text', (string) ($p->nationality ?: 'WNI')],
                'T' => ['text', (string) ($p->marital_status ?? '')],
                'U' => ['text', (string) ($p->education ?? '')],
                'V' => ['text', mb_strtoupper((string) ($p->occupation ?? ''))],
            ];

            $rowEl = $dom->createElementNS($ns, 'row');
            $rowEl->setAttribute('r', (string) $rowIndex);

            foreach ($values as $col => [$type, $val]) {
                if ($val === '' || is_null($val)) {
                    continue;
                }
                $cEl = $dom->createElementNS($ns, 'c');
                $cEl->setAttribute('r', $col . $rowIndex);
                if (isset($colStyles[$col])) {
                    $cEl->setAttribute('s', $colStyles[$col]);
                }

                if ($type === 'date') {
                    $vEl = $dom->createElementNS($ns, 'v', (string) $val);
                    $cEl->appendChild($vEl);
                } else {
                    $cEl->setAttribute('t', 'inlineStr');
                    $isEl = $dom->createElementNS($ns, 'is');
                    $tEl = $dom->createElementNS($ns, 't');
                    $tEl->appendChild($dom->createTextNode((string) $val));
                    $isEl->appendChild($tEl);
                    $cEl->appendChild($isEl);
                }
                $rowEl->appendChild($cEl);
            }

            $sheetData->appendChild($rowEl);
            $rowIndex++;
        }

        // Update tag <dimension> bila ada
        $dimEl = $dom->getElementsByTagNameNS($ns, 'dimension')->item(0);
        if ($dimEl) {
            $dimEl->setAttribute('ref', 'A1:V' . max(2, $rowIndex - 1));
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', $dom->saveXML());
        $zip->close();

        ActivityLogger::log(
            action: 'export',
            module: 'operations',
            description: "Export langsung SISKOPATUH (.{$ext}) paket {$package->name} ({$registrations->count()} jemaah).",
            subject: $package
        );

        $mime = $ext === 'xlsm'
            ? 'application/vnd.ms-excel.sheet.macroEnabled.12'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return response()->download($tmpPath, 'SISKOPATUH-' . $package->code . '.' . $ext, [
            'Content-Type' => $mime,
        ])->deleteFileAfterSend(true);
    }

    /**
     * Export 22 Kolom Identik Template SISKOPATUH Kemenhaj (siap copy-paste ke .xlsm resmi)
     */
    public function siskopatuhCsv(Package $package): StreamedResponse
    {
        $registrations = $this->packageRegistrations($package);

        ActivityLogger::log(
            action: 'export',
            module: 'operations',
            description: "Export Template SISKOPATUH (22 kolom) paket {$package->name} ({$registrations->count()} jemaah).",
            subject: $package
        );

        $filename = 'SISKOPATUH-' . $package->code . '.csv';

        return response()->streamDownload(function () use ($registrations) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Title', 'Nama', 'Nama Ayah', 'Jenis Identitas', 'No. Identitas',
                'Nama Paspor', 'No. Paspor', 'Tgl Dikeluarkan', 'Kota Paspor',
                'Tempat Lahir', 'Tgl Lahir', 'Alamat', 'Provinsi', 'Kabupaten',
                'Kecamatan', 'Kelurahan', 'No. Telepon', 'No. HP',
                'Kewarganegaraan', 'Status Pernikahan', 'Pendidikan', 'Pekerjaan',
            ]);

            foreach ($registrations as $reg) {
                $p = $reg->pilgrim;
                $pp = $reg->passport ?? $p->activePassport;

                fputcsv($out, [
                    $this->siskopatuhTitle($p),
                    mb_strtoupper((string) $p->full_name),
                    mb_strtoupper((string) ($p->father_name ?? '')),
                    'NIK',
                    "'" . $p->nik,
                    mb_strtoupper((string) ($pp?->passport_name ?: $p->full_name)),
                    $pp?->passport_number ?? '',
                    $pp?->issue_date?->format('Y-m-d') ?? '',
                    mb_strtoupper((string) ($pp?->issuing_office ?? '')),
                    mb_strtoupper((string) ($p->birth_place ?? '')),
                    $p->birth_date?->format('Y-m-d') ?? '',
                    mb_strtoupper((string) ($p->address ?? '')),
                    mb_strtoupper((string) ($p->province ?? '')),
                    mb_strtoupper((string) ($p->city ?? '')),
                    mb_strtoupper((string) ($p->district ?? '')),
                    mb_strtoupper((string) ($p->village ?? '')),
                    $p->home_phone ?? '',
                    $p->phone ?? '',
                    $p->nationality ?: 'WNI',
                    $p->marital_status ?? '',
                    $p->education ?? '',
                    mb_strtoupper((string) ($p->occupation ?? '')),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Export Format Manifest Maskapai (MR/MRS/MSTR/MISS/INF, DOB YYYY-MM-DD, IDN, DOI, DOE, Keterangan)
     */
    public function airlineManifestCsv(Package $package): StreamedResponse
    {
        $registrations = $this->packageRegistrations($package);

        ActivityLogger::log(
            action: 'export',
            module: 'operations',
            description: "Export Manifest Maskapai paket {$package->name}.",
            subject: $package
        );

        $filename = 'Manifest-Maskapai-' . $package->code . '.csv';

        return response()->streamDownload(function () use ($registrations) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'NO', 'MR/MRS/MSTR/MISS/INF', 'NAME', 'PLACE OF BIRTH', 'DOB (YYYY-MM-DD)',
                'NATIONALITY', 'NO PASSPORT', 'DOI', 'DOE', 'KETERANGAN',
            ]);

            foreach ($registrations as $idx => $reg) {
                $p = $reg->pilgrim;
                $pp = $reg->passport ?? $p->activePassport;
                $ket = $reg->mahrom_name
                    ? mb_strtoupper(trim(($reg->mahrom_relation ?: 'KELUARGA') . ' DARI ' . $reg->mahrom_name))
                    : mb_strtoupper((string) ($reg->seat_relation ?: 'SINGLE'));

                fputcsv($out, [
                    $idx + 1,
                    $this->airlineTitle($p),
                    mb_strtoupper((string) ($pp?->passport_name ?: $p->full_name)),
                    mb_strtoupper((string) ($p->birth_place ?? '')),
                    $p->birth_date?->format('Y-m-d') ?? '',
                    ($p->nationality === 'WNA') ? 'WNA' : 'IDN',
                    $pp?->passport_number ?? '',
                    $pp?->issue_date?->format('Y-m-d') ?? '',
                    $pp?->expiry_date?->format('Y-m-d') ?? '',
                    $ket,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Export Data ID Card Tas & Stiker Koper (9 kolom + ID SISKOPATUH)
     */
    public function idCardLuggageCsv(Package $package): StreamedResponse
    {
        $registrations = $this->packageRegistrations($package);

        ActivityLogger::log(
            action: 'export',
            module: 'operations',
            description: "Export Data ID Card & Stiker Koper paket {$package->name}.",
            subject: $package
        );

        $filename = 'IDCard-StikerKoper-' . $package->code . '.csv';

        return response()->streamDownload(function () use ($package, $registrations) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'NO', 'NO KOPER / KAMAR', 'NAMA SESUAI PASPOR', 'NO PASPOR', 'ID SISKOPATUH / NPU',
                'HOTEL MEKKAH', 'HOTEL MADINAH', 'NO TELP TOUR LEADER', 'NO TELP MUTHAWIF', 'NO TELP PIC', 'CHECK',
            ]);

            foreach ($registrations as $idx => $reg) {
                $p = $reg->pilgrim;
                $pp = $reg->passport ?? $p->activePassport;

                fputcsv($out, [
                    $idx + 1,
                    $reg->luggage_number ?: ($reg->room_number ?: '-'),
                    mb_strtoupper((string) ($pp?->passport_name ?: $p->full_name)),
                    $pp?->passport_number ?? '',
                    $reg->kemenhaj_id ?? '',
                    $package->hotel_makkah ?? '',
                    $package->hotel_madinah ?? '',
                    $package->tour_leader_phone ?? '',
                    $package->muthawif_phone ?? '',
                    $package->pic_phone ?? '',
                    $reg->id_card_checked ? 'V' : '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Export Matriks Kekurangan Dokumen & Vaksin (CSV)
     */
    public function shortageCsv(Package $package): StreamedResponse
    {
        $registrations = $this->packageRegistrations($package);
        $docItems = EquipmentItem::where('item_type', 'document')->where('is_active', true)->orderBy('code')->get();

        ActivityLogger::log(
            action: 'export',
            module: 'operations',
            description: "Export Matriks Kekurangan Dokumen & Vaksin paket {$package->name}.",
            subject: $package
        );

        $filename = 'Kekurangan-Dokumen-' . $package->code . '.csv';

        return response()->streamDownload(function () use ($package, $registrations, $docItems) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $headers = ['NO', 'L/P', 'NAMA', 'USIA', 'PASPOR', 'STATUS PASPOR', 'VAKSIN', 'EXP VAKSIN'];
            foreach ($docItems as $doc) {
                $headers[] = $doc->name;
            }
            $headers[] = 'KETERANGAN / WARNING';
            fputcsv($out, $headers);

            foreach ($registrations as $idx => $reg) {
                $p = $reg->pilgrim;
                $pp = $reg->passport ?? $p->activePassport;
                $docMap = $reg->equipments->keyBy('equipment_item_id');
                $warns = collect($reg->nameDiscrepancies())->map(fn ($w) => 'Beda ejaan ' . $w['source'])->implode('; ');

                $row = [
                    $idx + 1,
                    $p->gender,
                    mb_strtoupper((string) $p->full_name),
                    $p->age ?? '',
                    $pp?->passport_number ?? 'BELUM ADA',
                    strtoupper($reg->passportValidityStatus()),
                    strtoupper($p->effectiveVaccineStatus($package->departure_date)),
                    $p->vaccine_expiry_date?->format('Y-m-d') ?? '',
                ];

                foreach ($docItems as $doc) {
                    $de = $docMap->get($doc->id);
                    if ($de && $de->is_submitted) {
                        $row[] = 'V';
                    } elseif ($de && $de->ownership === 'company') {
                        $row[] = 'PROSES TRAVEL';
                    } else {
                        $row[] = 'BELUM';
                    }
                }
                $row[] = $warns;
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Cetak PDF Rooming List Hotel
     */
    public function roomListPdf(Package $package): Response
    {
        $registrations = $this->packageRegistrations($package);
        $roomGroups = $registrations
            ->groupBy(fn (Registration $r) => ! empty($r->room_number) ? strtoupper(trim($r->room_number)) : 'BELUM DIATUR')
            ->sortKeys();

        return ChromePrint::render('print.ops_roomlist', [
            'package' => $package,
            'roomGroups' => $roomGroups,
            'totalPilgrims' => $registrations->count(),
            'travel' => $this->travelProfile(),
        ], 'RoomingList-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak PDF Block Seat Pesawat & Daftar Absensi
     */
    public function blockSeatPdf(Package $package): Response
    {
        $registrations = $this->packageRegistrations($package);

        return ChromePrint::render('print.ops_blockseat', [
            'package' => $package,
            'registrations' => $registrations,
            'travel' => $this->travelProfile(),
        ], 'BlockSeat-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak PDF Stiker Koper (No. Koper = No. Kamar)
     */
    public function luggageStickersPdf(Package $package): Response
    {
        $registrations = $this->packageRegistrations($package);

        return ChromePrint::render('print.ops_stickers', [
            'package' => $package,
            'registrations' => $registrations,
            'travel' => $this->travelProfile(),
        ], 'StikerKoper-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak PDF Daftar Pengajuan Kolektif Easy Passport
     */
    public function easyPassportPdf(Request $request, Package $package): Response
    {
        $registrations = $this->packageRegistrations($package, null, true);
        $office = $request->filled('immigration_office_id')
            ? ImmigrationOffice::find((int) $request->query('immigration_office_id'))
            : ImmigrationOffice::orderBy('id')->first();

        return ChromePrint::render('print.ops_easy_passport', [
            'package' => $package,
            'registrations' => $registrations,
            'office' => $office,
            'letterDate' => $request->query('letter_date', now()->format('Y-m-d')),
            'travel' => $this->travelProfile(),
        ], 'EasyPassport-' . $package->code, 'A4', 'landscape');
    }

    protected function formatLetterNumber(string $template, int $seq, string $letterDate): string
    {
        $dt = \Carbon\Carbon::parse($letterDate);
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $branch = strtoupper(trim((string) Setting::getValue('letter_branch_code', 'PUSAT')));
        $company = strtoupper(trim((string) Setting::getValue('letter_company_code', 'TRV')));

        return strtr($template, [
            '{CABANG}' => $branch,
            '{KODE}' => $company,
            '{NO}' => (string) $seq,
            '{NO3}' => str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
            '{NO4}' => str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            '{ROMAWI}' => $romans[(int) $dt->format('n')] ?? $dt->format('m'),
            '{BULAN}' => $dt->format('m'),
            '{TAHUN}' => $dt->format('Y'),
        ]);
    }

    /**
     * Cetak PDF Surat Rekomendasi Pembuatan Paspor (Rangkap 3: Kemenag + Kantor Imigrasi + SPJJ)
     */
    public function rekomPassportPdf(Request $request, Package $package): Response
    {
        $singleId = $request->filled('registration_id') ? (int) $request->query('registration_id') : null;
        $registrations = $this->packageRegistrations($package, $singleId, ! $singleId);
        $office = $request->filled('immigration_office_id')
            ? ImmigrationOffice::find((int) $request->query('immigration_office_id'))
            : ImmigrationOffice::orderBy('id')->first();

        $travel = $this->travelProfile();
        $kemenagQ = trim((string) $request->query('kemenag_office', ''));
        if ($kemenagQ === '' || strtolower($kemenagQ) === 'null') {
            $kemenagQ = '';
        }
        $kemenagTarget = $kemenagQ ?: ($travel['kemenag_office'] ?: 'Kabupaten / Kota Setempat');
        $letterDate = $request->query('letter_date', now()->format('Y-m-d'));

        $manualKemenag = trim((string) $request->query('letter_no_kemenag', ''));
        $manualKanim = trim((string) $request->query('letter_no_kanim', ''));
        $manualSpjj = trim((string) $request->query('letter_no_spjj', ''));

        $tplKemenag = Setting::getValue('letter_format_kemenag', '{CABANG}/{NO}/{KODE}/KEMENAG/{ROMAWI}/{TAHUN}');
        $tplKanim = Setting::getValue('letter_format_kanim', '{CABANG}/{NO}/{KODE}/KANIM/{ROMAWI}/{TAHUN}');
        $tplSpjj = Setting::getValue('letter_format_spjj', '{CABANG}/SPJJ/{KODE}/{NO}/{ROMAWI}/{TAHUN}');

        // Tetapkan nomor urut otomatis & kunci per pendaftaran (cetak ulang tidak menghabiskan nomor baru)
        $letterNumbers = [];
        DB::transaction(function () use ($registrations, $letterDate, $manualKemenag, $manualKanim, $manualSpjj, $tplKemenag, $tplKanim, $tplSpjj, &$letterNumbers) {
            $lastSeq = (int) Setting::getValue('letter_last_seq', '0');
            $seqUpdated = false;

            foreach ($registrations as $reg) {
                $seq = $reg->passport_letter_seq;
                if (! $seq && ($manualKemenag === '' || $manualKanim === '' || $manualSpjj === '')) {
                    $lastSeq++;
                    $seq = $lastSeq;
                    $reg->update(['passport_letter_seq' => $seq]);
                    $seqUpdated = true;
                }
                $effectiveSeq = $seq ?: ($lastSeq + 1);

                $letterNumbers[$reg->id] = [
                    'kemenag' => $manualKemenag !== '' ? $manualKemenag : $this->formatLetterNumber($tplKemenag, $effectiveSeq, $letterDate),
                    'kanim' => $manualKanim !== '' ? $manualKanim : $this->formatLetterNumber($tplKanim, $effectiveSeq, $letterDate),
                    'spjj' => $manualSpjj !== '' ? $manualSpjj : $this->formatLetterNumber($tplSpjj, $effectiveSeq, $letterDate),
                ];
            }

            if ($seqUpdated) {
                Setting::setValue('letter_last_seq', (string) $lastSeq);
            }
        });

        return ChromePrint::render('print.ops_rekom_passport', [
            'package' => $package,
            'registrations' => $registrations,
            'office' => $office,
            'kemenagTarget' => $kemenagTarget,
            'letterNumbers' => $letterNumbers,
            'letterDate' => $letterDate,
            'travel' => $travel,
        ], 'RekomPaspor-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak PDF Surat Kuasa Pengambilan Paspor (Fleksibel: Penerima Kuasa dapat diubah saat cetak)
     */
    public function suratKuasaPdf(Request $request, Package $package): Response
    {
        $singleId = $request->filled('registration_id') ? (int) $request->query('registration_id') : null;
        $registrations = $this->packageRegistrations($package, $singleId, ! $singleId);
        $travel = $this->travelProfile();

        $clean = fn (string $k, ?string $fallback) => (strtolower(trim((string) $request->query($k, ''))) === 'null' || trim((string) $request->query($k, '')) === '')
            ? (string) ($fallback ?? '')
            : trim((string) $request->query($k, ''));

        $proxy = [
            'name' => $clean('proxy_name', $travel['proxy_name']),
            'birth' => $clean('proxy_birth', $travel['proxy_birth']),
            'address' => $clean('proxy_address', $travel['proxy_address']),
            'nik' => $clean('proxy_nik', $travel['proxy_nik']),
            'purpose' => $clean('proxy_purpose', 'pengambilan paspor saya'),
        ];

        return ChromePrint::render('print.ops_surat_kuasa', [
            'package' => $package,
            'registrations' => $registrations,
            'proxy' => $proxy,
            'letterDate' => $request->query('letter_date', now()->format('Y-m-d')),
            'travel' => $travel,
        ], 'SuratKuasa-Paspor-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak PDF Surat Pernyataan Pembuatan Paspor (Format Standar Imigrasi)
     */
    public function suratPernyataanPdf(Request $request, Package $package): Response
    {
        $singleId = $request->filled('registration_id') ? (int) $request->query('registration_id') : null;
        $registrations = $this->packageRegistrations($package, $singleId, ! $singleId);

        return ChromePrint::render('print.ops_surat_pernyataan', [
            'package' => $package,
            'registrations' => $registrations,
            'letterDate' => $request->query('letter_date', now()->format('Y-m-d')),
            'travel' => $this->travelProfile(),
        ], 'SuratPernyataan-Paspor-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak Surat Pernyataan Penambahan Nama (Min. 2 Suku Kata / Bin-Binti Ayah)
     * Mode massal otomatis menyaring jemaah dengan nama < 2 suku kata (1 kata).
     */
    public function suratPenambahanNamaPdf(Request $request, Package $package): Response
    {
        $singleId = $request->filled('registration_id') ? (int) $request->query('registration_id') : null;
        $registrations = $this->packageRegistrations($package, $singleId, false);

        if (! $singleId) {
            $filtered = $registrations->filter(function (Registration $reg) {
                $words = array_filter(preg_split('/\s+/', trim((string) $reg->pilgrim?->full_name)));

                return count($words) < 2;
            })->values();

            if ($filtered->isNotEmpty()) {
                $registrations = $filtered;
            }
        }

        return ChromePrint::render('print.ops_surat_penambahan_nama', [
            'package' => $package,
            'registrations' => $registrations,
            'letterDate' => $request->query('letter_date', now()->format('Y-m-d')),
            'travel' => $this->travelProfile(),
        ], 'SuratPenambahanNama-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak PDF Surat Pernyataan Orang Tua (untuk Anak Usia <= 17 Tahun — Format Standar Ditjen Imigrasi)
     * Mode massal otomatis menyaring jemaah usia <= 17 tahun.
     */
    public function suratOrangTuaPdf(Request $request, Package $package): Response
    {
        $singleId = $request->filled('registration_id') ? (int) $request->query('registration_id') : null;
        $registrations = $this->packageRegistrations($package, $singleId, false);

        if (! $singleId) {
            $filtered = $registrations->filter(function (Registration $reg) {
                $age = $reg->pilgrim?->age;

                return ! is_null($age) && $age <= 17;
            })->values();

            if ($filtered->isNotEmpty()) {
                $registrations = $filtered;
            }
        }

        // Cari data orang tua otomatis dari anggota keluarga ber-No. KK sama (jika ikut terdaftar)
        $parentsByReg = [];
        foreach ($registrations as $reg) {
            $p = $reg->pilgrim;
            $parent = null;
            if ($p && $p->no_kk) {
                $family = \App\Models\Pilgrim::where('no_kk', $p->no_kk)
                    ->where('id', '!=', $p->id)
                    ->get();

                // Prioritaskan nama yang cocok dengan father_name / mother_name, lalu orang dewasa tertua
                $parent = $family->first(fn ($fm) => $p->father_name && stripos($fm->full_name, $p->father_name) !== false)
                    ?? $family->first(fn ($fm) => $p->mother_name && stripos($fm->full_name, $p->mother_name) !== false)
                    ?? $family->filter(fn ($fm) => ! is_null($fm->age) && $fm->age >= 20)->sortByDesc('age')->first();
            }
            $parentsByReg[$reg->id] = $parent;
        }

        return ChromePrint::render('print.ops_surat_orang_tua', [
            'package' => $package,
            'registrations' => $registrations,
            'parentsByReg' => $parentsByReg,
            'letterDate' => $request->query('letter_date', now()->format('Y-m-d')),
            'travel' => $this->travelProfile(),
        ], 'SuratPernyataanOrangTua-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Export Manifest Tiket / Visa / Asuransi format .xlsx murni (anti berantakan di Excel Indonesia).
     */
    public function manifestXlsx(Package $package, \App\Services\SimpleXlsxService $xlsx): Response
    {
        $registrations = $this->packageRegistrations($package);

        $headers = [
            'NO',
            'MR/MRS',
            'NAME',
            'PLACE OF BIRTH',
            'DOB (YYYY-MM-DD)',
            'NATIONALITY',
            'NO PASSPORT',
            'DOI',
            'DOE',
            'KETERANGAN',
        ];

        $rows = [];
        foreach ($registrations as $idx => $reg) {
            $p = $reg->pilgrim;
            $pp = $reg->passport ?? $p->activePassport;
            $ket = trim((string) ($reg->mahrom_name ?: ($reg->mahrom_relation ?: 'SINGLE')));

            $rows[] = [
                $idx + 1,
                $this->airlineTitle($p),
                mb_strtoupper((string) ($pp?->passport_name ?: $p->full_name)),
                mb_strtoupper((string) ($p->birth_place ?? '')),
                $p->birth_date?->format('Y-m-d') ?? '',
                'IDN',
                $pp?->passport_number ?? '',
                $pp?->issue_date?->format('Y-m-d') ?? '',
                $pp?->expiry_date?->format('Y-m-d') ?? '',
                mb_strtoupper($ket),
            ];
        }

        $binary = $xlsx->buildXlsx($headers, $rows, 'MANIFEST');

        ActivityLogger::log(
            action: 'export',
            module: 'operations',
            description: "Export Manifest Tiket/Visa/Asuransi (.xlsx) paket {$package->name} ({$registrations->count()} jemaah).",
            subject: $package
        );

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Manifest-' . $package->code . '.xlsx"',
        ]);
    }

    /**
     * Cetak Absensi Manasik / Kegiatan (2 kolom rapi siap tanda tangan).
     */
    public function attendancePdf(Request $request, Package $package): Response
    {
        $registrations = $this->packageRegistrations($package);
        $title = trim((string) $request->query('title', 'ABSENSI MANASIK')) ?: 'ABSENSI MANASIK';
        $eventDate = (string) $request->query('date', now()->format('Y-m-d'));

        return ChromePrint::render('print.ops_attendance', [
            'package' => $package,
            'registrations' => $registrations,
            'title' => $title,
            'eventDate' => $eventDate,
            'travel' => $this->travelProfile(),
        ], 'Absensi-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak Label Nama Koper & Cover Paspor (grid 3 kolom siap gunting).
     */
    public function nameLabelsPdf(Package $package): Response
    {
        $registrations = $this->packageRegistrations($package);

        return ChromePrint::render('print.ops_name_labels', [
            'package' => $package,
            'registrations' => $registrations,
            'travel' => $this->travelProfile(),
        ], 'LabelNamaKoper-' . $package->code, 'A4', 'portrait');
    }

    /**
     * Cetak Penanda Pintu Kamar Hotel (dikelompokkan per nomor kamar).
     */
    public function roomDoorsPdf(Package $package): Response
    {
        $registrations = $this->packageRegistrations($package);
        $rooms = $registrations
            ->filter(fn (Registration $r) => trim((string) $r->room_number) !== '')
            ->groupBy(fn (Registration $r) => trim((string) $r->room_number))
            ->sortKeys(SORT_NATURAL);

        return ChromePrint::render('print.ops_room_doors', [
            'package' => $package,
            'rooms' => $rooms,
            'travel' => $this->travelProfile(),
        ], 'PenandaKamar-' . $package->code, 'A4', 'portrait');
    }
}

