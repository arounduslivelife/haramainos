<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\Package;
use App\Models\Registration;
use App\Models\RegistrationEquipment;
use App\Services\ActivityLogger;
use App\Services\SimpleXlsxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ImportCenterController extends Controller
{
    public function index(): View
    {
        $packages = Package::withCount('registrations')
            ->orderByDesc('departure_date')
            ->get();

        $documentItems = EquipmentItem::where('item_type', 'document')
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $stockedCount = EquipmentItem::where('item_type', 'stocked')->count();

        return view('import.index', compact('packages', 'documentItems', 'stockedCount'));
    }

    /**
     * Tab 2: Import Berkas Foto Massal (Multi-File: KTP, KK, D3, Foto, Paspor, Vaksin).
     * Otomatis mencocokkan nama file dengan nama jemaah / nama paspor pada paket terpilih.
     */
    public function importDocuments(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'doc_code' => ['required', 'string', 'exists:equipment_items,code'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'max:10240'],
        ]);

        $package = Package::findOrFail((int) $validated['package_id']);
        $docItem = EquipmentItem::where('code', $validated['doc_code'])->firstOrFail();

        $registrations = Registration::with(['pilgrim.activePassport', 'passport'])
            ->where('package_id', $package->id)
            ->get();

        if ($registrations->isEmpty()) {
            return redirect()->route('import.index', ['tab' => 'documents'])
                ->with('error', "Paket {$package->name} belum memiliki jemaah. Import data jemaah (.xlsm) terlebih dahulu di Tab 1.");
        }

        // Bangun indeks nama jemaah & nama paspor untuk pencocokan
        $candidates = [];
        foreach ($registrations as $reg) {
            $p = $reg->pilgrim;
            if (! $p) continue;
            $pp = $reg->passport ?? $p->activePassport;
            $candidates[] = [
                'reg' => $reg,
                'n1' => $this->normalizeName((string) $p->full_name),
                'n2' => $this->normalizeName((string) ($pp?->passport_name ?? '')),
            ];
        }

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'jfif', 'pdf'];
        $matchedCount = 0;
        $ignoredCount = 0;
        $unmatchedNames = [];

        foreach ($request->file('files', []) as $uploaded) {
            $origName = $uploaded->getClientOriginalName();
            $ext = strtolower($uploaded->getClientOriginalExtension());

            // Abaikan file sistem (Thumbs.db, .lnk, temporary ~$)
            if (! in_array($ext, $allowedExt, true) || str_starts_with($origName, '~$') || strtolower($origName) === 'thumbs.db') {
                $ignoredCount++;
                continue;
            }

            $fileKey = $this->normalizeFilename($origName);
            $matchedReg = $this->matchRegistrationByName($fileKey, $candidates);

            if (! $matchedReg) {
                $unmatchedNames[] = $origName;
                continue;
            }

            $storedPath = $uploaded->store('documents', 'public');

            // Simpan atau perbarui baris dokumen pada RegistrationEquipment
            $docEq = RegistrationEquipment::firstOrCreate(
                [
                    'registration_id' => $matchedReg->id,
                    'equipment_item_id' => $docItem->id,
                ],
                [
                    'ownership' => 'self',
                    'qty_required' => 1,
                    'qty_handed_over' => 0,
                    'unit_hpp' => 0,
                    'selling_price' => 0,
                ]
            );

            $docEq->update([
                'file_path' => $storedPath,
                'is_submitted' => true,
                'verified_by' => Auth::id(),
                'submitted_at' => now(),
            ]);

            // Sinkronisasi tambahan berdasarkan jenis dokumen
            $pilgrim = $matchedReg->pilgrim;
            if ($pilgrim) {
                if ($docItem->code === 'DOC-KTP' && empty($pilgrim->ktp_photo_path) && $ext !== 'pdf') {
                    $pilgrim->update(['ktp_photo_path' => $storedPath]);
                } elseif ($docItem->code === 'DOC-PASPOR' && $ext !== 'pdf') {
                    $pp = $matchedReg->passport ?? $pilgrim->activePassport;
                    if ($pp && empty($pp->photo_path)) {
                        $pp->update(['photo_path' => $storedPath]);
                    }
                } elseif ($docItem->code === 'DOC-VAKSIN') {
                    $pilgrim->update(['vaccine_status' => 'aktif']);
                } elseif ($docItem->code === 'DOC-POLIO') {
                    $doses = trim((string) ($pilgrim->vaccine_doses ?? ''));
                    if ($doses === '') {
                        $pilgrim->update(['vaccine_doses' => 'Polio']);
                    } elseif (! str_contains(strtolower($doses), 'polio')) {
                        $pilgrim->update(['vaccine_doses' => $doses . ' + Polio']);
                    }
                }
            }

            $matchedCount++;
        }

        ActivityLogger::log(
            action: 'import',
            module: 'import_center',
            description: "Import massal berkas {$docItem->name} untuk paket {$package->name}: {$matchedCount} berkas tertaut, " . count($unmatchedNames) . " tidak cocok."
        );

        $msg = "Import berkas {$docItem->name} selesai! {$matchedCount} berkas berhasil ditautkan ke jemaah paket {$package->name}.";
        if ($ignoredCount > 0) {
            $msg .= " ({$ignoredCount} file sistem/non-gambar diabaikan).";
        }

        $redirect = redirect()->route('import.index', ['tab' => 'documents'])->with('success', $msg);
        if (! empty($unmatchedNames)) {
            $redirect->with('unmatched_files', $unmatchedNames);
        }

        return $redirect;
    }

    /**
     * Tab 3: Import Operasional Paket (Manifest Tiket/DOE, Block Seat, Roomlist, Data Usia/Kesehatan).
     */
    public function importOperational(Request $request, SimpleXlsxService $xlsx): RedirectResponse
    {
        $validated = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'ops_type' => ['required', 'in:manifest_tiket,block_seat,roomlist,usia'],
            'file' => ['required', 'file', 'max:10240', function ($attr, $value, $fail) {
                if (! in_array(strtolower($value->getClientOriginalExtension()), ['xlsx', 'xlsm'], true)) {
                    $fail('File harus berformat Excel (.xlsx atau .xlsm).');
                }
            }],
        ]);

        $package = Package::findOrFail((int) $validated['package_id']);
        $opsType = $validated['ops_type'];

        try {
            $rawRows = $xlsx->parseRawRows($request->file('file')->getRealPath());
        } catch (\Throwable $e) {
            return redirect()->route('import.index', ['tab' => 'operational'])
                ->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        $registrations = Registration::with(['pilgrim.activePassport', 'passport'])
            ->where('package_id', $package->id)
            ->get();

        if ($registrations->isEmpty()) {
            return redirect()->route('import.index', ['tab' => 'operational'])
                ->with('error', "Paket {$package->name} belum memiliki jemaah. Import data jemaah terlebih dahulu di Tab 1.");
        }

        $candidates = [];
        $byPassport = [];
        foreach ($registrations as $reg) {
            $p = $reg->pilgrim;
            if (! $p) continue;
            $pp = $reg->passport ?? $p->activePassport;
            $candidates[] = [
                'reg' => $reg,
                'n1' => $this->normalizeName((string) $p->full_name),
                'n2' => $this->normalizeName((string) ($pp?->passport_name ?? '')),
            ];
            if ($pp?->passport_number) {
                $byPassport[strtoupper(trim($pp->passport_number))] = $reg;
            }
        }

        $updated = 0;
        $unmatched = [];

        try {
        DB::transaction(function () use ($rawRows, $opsType, $xlsx, $candidates, $byPassport, &$updated, &$unmatched) {
            if ($opsType === 'manifest_tiket') {
                // Header: NO | MR/MRS | NAME | [PLACE OF BIRTH] | DOB | NATIONALITY | NO PASSPORT | DOI | DOE | KETERANGAN
                $headerIdx = $this->findHeaderRowIndex($rawRows, ['NAME', 'PASSPORT']);
                if ($headerIdx === null) return;
                $hdr = $rawRows[$headerIdx];
                $colName = $this->findColIndex($hdr, ['NAME', 'NAMA']);
                $colPp = $this->findColIndex($hdr, ['PASSPORT', 'PASPOR']);
                $colKet = $this->findColIndex($hdr, ['KETERANGAN']);
                // Cari 2 kolom DOI/DOE (kadang keduanya tertulis DOI di file asli)
                $doiCols = [];
                foreach ($hdr as $ci => $hv) {
                    $u = strtoupper(trim($hv));
                    if (str_contains($u, 'DOI') || str_contains($u, 'DOE') || str_contains($u, 'EXPIRED')) {
                        $doiCols[] = $ci;
                    }
                }
                $colDoi = $doiCols[0] ?? null;
                $colDoe = $doiCols[1] ?? null;

                for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
                    $r = $rawRows[$i];
                    $name = trim((string) ($r[$colName] ?? ''));
                    $ppNo = strtoupper(trim((string) ($colPp !== null ? ($r[$colPp] ?? '') : '')));
                    if ($name === '' && $ppNo === '') continue;

                    $reg = ($ppNo !== '' && isset($byPassport[$ppNo]))
                        ? $byPassport[$ppNo]
                        : $this->matchRegistrationByName($this->normalizeName($name), $candidates);

                    if (! $reg) {
                        if ($name !== '') $unmatched[] = $name;
                        continue;
                    }

                    $pp = $reg->passport ?? $reg->pilgrim?->activePassport;
                    $doi = $colDoi !== null ? $xlsx->parseExcelDate($r[$colDoi] ?? null) : null;
                    $doe = $colDoe !== null ? $xlsx->parseExcelDate($r[$colDoe] ?? null) : null;
                    if ($pp && ($doi || $doe)) {
                        $pp->update([
                            'issue_date' => $doi ?: $pp->issue_date,
                            'expiry_date' => $doe ?: $pp->expiry_date,
                        ]);
                    }
                    if ($pp) {
                        $pasporDocId = EquipmentItem::where('code', 'DOC-PASPOR')->value('id');
                        if ($pasporDocId) {
                            RegistrationEquipment::updateOrCreate(
                                ['registration_id' => $reg->id, 'equipment_item_id' => $pasporDocId],
                                ['ownership' => 'self', 'qty_required' => 1, 'is_submitted' => true, 'verified_by' => Auth::id(), 'verified_at' => now()]
                            );
                        }
                    }

                    $ket = trim((string) ($colKet !== null ? ($r[$colKet] ?? '') : ''));
                    if ($ket !== '' && strtoupper($ket) !== 'SINGLE') {
                        $reg->update([
                            'mahrom_name' => $reg->mahrom_name ?: mb_substr($ket, 0, 150),
                            'mahrom_relation' => mb_substr($ket, 0, 50),
                        ]);
                    }
                    $updated++;
                }
            } elseif ($opsType === 'block_seat') {
                // Header: NO | L/P | NAMA | HUBUNGAN | NOMOR SEAT
                $headerIdx = $this->findHeaderRowIndex($rawRows, ['NAMA', 'SEAT']);
                if ($headerIdx === null) return;
                $hdr = $rawRows[$headerIdx];
                $colName = $this->findColIndex($hdr, ['NAMA']);
                $colHub = $this->findColIndex($hdr, ['HUBUNGAN']);
                $colSeat = $this->findColIndex($hdr, ['SEAT']);

                for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
                    $r = $rawRows[$i];
                    $name = trim((string) ($r[$colName] ?? ''));
                    if ($name === '' || is_numeric($name)) continue;

                    $reg = $this->matchRegistrationByName($this->normalizeName($name), $candidates);
                    if (! $reg) {
                        $unmatched[] = $name;
                        continue;
                    }

                    $payload = [];
                    $seat = trim((string) ($colSeat !== null ? ($r[$colSeat] ?? '') : ''));
                    $hub = trim((string) ($colHub !== null ? ($r[$colHub] ?? '') : ''));
                    if ($seat !== '') $payload['seat_number'] = strtoupper(mb_substr($seat, 0, 20));
                    if ($hub !== '') {
                        $payload['seat_relation'] = mb_substr($hub, 0, 60);
                        $payload['mahrom_relation'] = mb_substr($hub, 0, 50);
                    }
                    if (! empty($payload)) {
                        $reg->update($payload);
                        $updated++;
                    }
                }
            } elseif ($opsType === 'usia') {
                // Header: NO | NAMA | TANGGAL LAHIR | USIA | RIWAYAT KESEHATAN
                $headerIdx = $this->findHeaderRowIndex($rawRows, ['NAMA', 'USIA']);
                if ($headerIdx === null) return;
                $hdr = $rawRows[$headerIdx];
                $colName = $this->findColIndex($hdr, ['NAMA']);
                $colHealth = $this->findColIndex($hdr, ['KESEHATAN', 'RIWAYAT']);

                for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
                    $r = $rawRows[$i];
                    $name = trim((string) ($r[$colName] ?? ''));
                    $health = trim((string) ($colHealth !== null ? ($r[$colHealth] ?? '') : ''));
                    if ($name === '' || $health === '' || $health === '-') continue;

                    $reg = $this->matchRegistrationByName($this->normalizeName($name), $candidates);
                    if (! $reg || ! $reg->pilgrim) {
                        $unmatched[] = $name;
                        continue;
                    }

                    $reg->pilgrim->update(['medical_history' => $health]);
                    if (stripos($health, 'KURSI RODA') !== false) {
                        $reg->update(['needs_wheelchair' => true]);
                    }
                    $updated++;
                }
            } elseif ($opsType === 'roomlist') {
                // Fleksibel: cari baris header dengan NAMA & KAMAR/ROOM
                $headerIdx = $this->findHeaderRowIndex($rawRows, ['NAMA']);
                if ($headerIdx === null) return;
                $hdr = $rawRows[$headerIdx];
                $colName = $this->findColIndex($hdr, ['NAMA', 'NAME']);
                $colRoomNo = $this->findColIndex($hdr, ['NO KAMAR', 'KAMAR', 'ROOM NO', 'ROOM']);
                $colRoomType = $this->findColIndex($hdr, ['TIPE', 'TYPE', 'JENIS']);

                $currentRoom = '';
                $currentType = '';
                for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
                    $r = $rawRows[$i];
                    $roomCell = trim((string) ($colRoomNo !== null ? ($r[$colRoomNo] ?? '') : ''));
                    $typeCell = strtoupper(trim((string) ($colRoomType !== null ? ($r[$colRoomType] ?? '') : '')));
                    if ($roomCell !== '') $currentRoom = $roomCell;
                    if ($typeCell !== '') $currentType = $typeCell;

                    $name = trim((string) ($colName !== null ? ($r[$colName] ?? '') : ''));
                    if ($name === '' || is_numeric($name)) continue;

                    $reg = $this->matchRegistrationByName($this->normalizeName($name), $candidates);
                    if (! $reg) {
                        $unmatched[] = $name;
                        continue;
                    }

                    $payload = [];
                    if ($currentRoom !== '') $payload['room_number'] = strtoupper(mb_substr($currentRoom, 0, 30));
                    if (str_contains($currentType, 'QUINT')) $payload['room_type'] = 'quint';
                    elseif (str_contains($currentType, 'DOUBLE')) $payload['room_type'] = 'double';
                    elseif (str_contains($currentType, 'TRIPLE')) $payload['room_type'] = 'triple';
                    elseif (str_contains($currentType, 'QUAD')) $payload['room_type'] = 'quad';

                    if (! empty($payload)) {
                        $reg->update($payload);
                        $updated++;
                    }
                }
            }
        });
        } catch (\Throwable $e) {
            return redirect()->route('import.index', ['tab' => 'operational'])
                ->with('error', 'Terjadi kesalahan saat menyimpan data operasional: ' . $e->getMessage());
        }

        ActivityLogger::log(
            action: 'import',
            module: 'import_center',
            description: "Import operasional ({$opsType}) untuk paket {$package->name}: {$updated} data jemaah diperbarui."
        );

        $redirect = redirect()->route('import.index', ['tab' => 'operational'])
            ->with('success', "Import operasional berhasil! {$updated} jemaah pada paket {$package->name} diperbarui.");

        if (! empty($unmatched)) {
            $redirect->with('unmatched_ops', array_slice(array_values(array_unique($unmatched)), 0, 25));
        }

        return $redirect;
    }

    /**
     * Tab 4: Download Template Excel Stok Awal Perlengkapan (.xlsx).
     */
    public function downloadStockTemplate(SimpleXlsxService $xlsx): Response
    {
        $items = EquipmentItem::where('item_type', 'stocked')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $headers = ['kode', 'nama_item', 'peruntukan', 'stok_saat_ini', 'stok_awal_baru', 'hpp_rata_rata'];
        $rows = [];
        foreach ($items as $it) {
            $rows[] = [
                $it->code,
                $it->name,
                $it->target_gender === 'L' ? 'Pria' : ($it->target_gender === 'P' ? 'Wanita' : 'Semua'),
                (string) $it->stock_qty,
                (string) $it->stock_qty,
                (string) ((int) $it->avg_hpp),
            ];
        }

        $binary = $xlsx->buildXlsx($headers, $rows, 'Stok Awal Perlengkapan');

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template-Stok-Awal-HaramainOS.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Tab 4: Import Stok Awal Perlengkapan (.xlsx).
     */
    public function importStock(Request $request, SimpleXlsxService $xlsx): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', function ($attr, $value, $fail) {
                if (strtolower($value->getClientOriginalExtension()) !== 'xlsx') {
                    $fail('File harus berformat Excel (.xlsx).');
                }
            }],
        ]);

        try {
            $rows = $xlsx->parseXlsx($request->file('file')->getRealPath());
        } catch (\Throwable $e) {
            return redirect()->route('import.index', ['tab' => 'stock'])
                ->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        $updated = 0;
        DB::transaction(function () use ($rows, &$updated) {
            foreach ($rows as $row) {
                $code = strtoupper(trim((string) ($row['kode'] ?? '')));
                if ($code === '') continue;

                $item = EquipmentItem::where('code', $code)->where('item_type', 'stocked')->first();
                if (! $item) continue;

                $newStock = (int) preg_replace('/\D/', '', (string) ($row['stok_awal_baru'] ?? $item->stock_qty));
                $newHpp = (float) preg_replace('/\D/', '', (string) ($row['hpp_rata_rata'] ?? $item->avg_hpp));

                $item->update([
                    'stock_qty' => $newStock,
                    'avg_hpp' => $newHpp,
                ]);
                $updated++;
            }

            ActivityLogger::log(
                action: 'import',
                module: 'import_center',
                description: "Import stok awal perlengkapan (.xlsx): {$updated} item diperbarui."
            );
        });

        return redirect()->route('import.index', ['tab' => 'stock'])
            ->with('success', "Stok awal & HPP untuk {$updated} item perlengkapan berhasil diperbarui.");
    }

    protected function normalizeName(string $s): string
    {
        $s = strtoupper(trim($s));
        $s = preg_replace('/[^A-Z0-9]+/', ' ', $s);

        return trim((string) preg_replace('/\s+/', ' ', $s));
    }

    protected function normalizeFilename(string $filename): string
    {
        $s = preg_replace('/\.(jpe?g|png|webp|jfif|pdf)$/i', '', $filename);
        $s = preg_replace('/^(KTP|KK|PASPOR|FOTO|VAKSIN|D3)\s+/i', '', (string) $s);
        $s = preg_replace('/\s*-\s*(MENINGITIS|POLIO|KTP|KK|PASPOR|FOTO|VAKSIN|D3).*$/i', '', (string) $s);

        return $this->normalizeName((string) $s);
    }

    /**
     * @param array<int, array{reg: Registration, n1: string, n2: string}> $candidates
     */
    protected function matchRegistrationByName(string $needle, array $candidates): ?Registration
    {
        if ($needle === '' || strlen($needle) < 3) {
            return null;
        }

        // 1. Exact match pada Nama KTP atau Nama Paspor
        foreach ($candidates as $c) {
            if ($needle === $c['n1'] || ($c['n2'] !== '' && $needle === $c['n2'])) {
                return $c['reg'];
            }
        }

        // 2. Substring match yang aman (minimal 5 karakter)
        if (strlen($needle) >= 5) {
            $hits = [];
            foreach ($candidates as $c) {
                if (
                    str_contains($c['n1'], $needle)
                    || str_contains($needle, $c['n1'])
                    || ($c['n2'] !== '' && (str_contains($c['n2'], $needle) || str_contains($needle, $c['n2'])))
                ) {
                    $hits[] = $c['reg'];
                }
            }
            if (count($hits) === 1) {
                return $hits[0];
            }
        }

        // 3. Kemiripan tinggi >= 90% (menangani typo 1-2 huruf seperti YATI SETIAYANI vs YATI SETIYANI)
        $bestPct = 0.0;
        $bestReg = null;
        foreach ($candidates as $c) {
            similar_text($needle, $c['n1'], $pct1);
            $pct2 = 0.0;
            if ($c['n2'] !== '') {
                similar_text($needle, $c['n2'], $pct2);
            }
            $pct = max($pct1, $pct2);
            if ($pct > $bestPct) {
                $bestPct = $pct;
                $bestReg = $c['reg'];
            }
        }

        return $bestPct >= 90.0 ? $bestReg : null;
    }

    /**
     * @param array<int, array<int, string>> $rawRows
     * @param array<int, string> $mustContainKeywords
     */
    protected function findHeaderRowIndex(array $rawRows, array $mustContainKeywords): ?int
    {
        $limit = min(20, count($rawRows));
        for ($i = 0; $i < $limit; $i++) {
            $joined = strtoupper(implode(' ', $rawRows[$i]));
            $allFound = true;
            foreach ($mustContainKeywords as $kw) {
                if (! str_contains($joined, strtoupper($kw))) {
                    $allFound = false;
                    break;
                }
            }
            if ($allFound) {
                return $i;
            }
        }

        return null;
    }

    /**
     * @param array<int, string> $headerRow
     * @param array<int, string> $keywords
     */
    protected function findColIndex(array $headerRow, array $keywords): ?int
    {
        foreach ($headerRow as $colIdx => $label) {
            $u = strtoupper(trim($label));
            foreach ($keywords as $kw) {
                if (str_contains($u, strtoupper($kw))) {
                    return $colIdx;
                }
            }
        }

        return null;
    }
}

