<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Models\ImmigrationOffice;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AppUpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'travel_name' => Setting::getValue('travel_name', 'HaramainOS Travel'),
            'travel_tagline' => Setting::getValue('travel_tagline', 'Penyelenggara Perjalanan Ibadah Umrah & Haji'),
            'travel_address' => Setting::getValue('travel_address', ''),
            'travel_phone' => Setting::getValue('travel_phone', ''),
            'travel_email' => Setting::getValue('travel_email', ''),
            'travel_ppiu' => Setting::getValue('travel_ppiu', ''),
            'travel_website' => Setting::getValue('travel_website', ''),
            'travel_social' => Setting::getValue('travel_social', ''),
            'travel_brand_color' => Setting::getValue('travel_brand_color', '#065f46'),
            'travel_logo_path' => Setting::getValue('travel_logo_path', ''),
            'travel_header_image_path' => Setting::getValue('travel_header_image_path', ''),
            'travel_footer_image_path' => Setting::getValue('travel_footer_image_path', ''),
            'siskopatuh_template_path' => Setting::getValue('siskopatuh_template_path', ''),
            'ai_ocr_enabled' => Setting::getValue('ai_ocr_enabled', '0'),
            'gemini_api_key' => Setting::getValue('gemini_api_key', ''),
            'ai_ocr_usage_today' => Setting::getValue('ai_ocr_usage_date', '') === now()->toDateString()
                ? (int) Setting::getValue('ai_ocr_usage_count', '0')
                : 0,
            'travel_city' => Setting::getValue('travel_city', ''),
            'travel_director_name' => Setting::getValue('travel_director_name', ''),
            'travel_director_title' => Setting::getValue('travel_director_title', 'Direktur Utama'),
            'travel_kemenag_office' => Setting::getValue('travel_kemenag_office', ''),
            'proxy_receiver_name' => Setting::getValue('proxy_receiver_name', ''),
            'proxy_receiver_birth' => Setting::getValue('proxy_receiver_birth', ''),
            'proxy_receiver_address' => Setting::getValue('proxy_receiver_address', ''),
            'proxy_receiver_nik' => Setting::getValue('proxy_receiver_nik', ''),
            'letter_last_seq' => Setting::getValue('letter_last_seq', '0'),
            'letter_branch_code' => Setting::getValue('letter_branch_code', 'PUSAT'),
            'letter_company_code' => Setting::getValue('letter_company_code', 'TRV'),
            'letter_format_kemenag' => Setting::getValue('letter_format_kemenag', '{CABANG}/{NO}/{KODE}/KEMENAG/{ROMAWI}/{TAHUN}'),
            'letter_format_kanim' => Setting::getValue('letter_format_kanim', '{CABANG}/{NO}/{KODE}/KANIM/{ROMAWI}/{TAHUN}'),
            'letter_format_spjj' => Setting::getValue('letter_format_spjj', '{CABANG}/SPJJ/{KODE}/{NO}/{ROMAWI}/{TAHUN}'),
            'registration_prefix' => Setting::getValue('registration_prefix', 'REG'),
            'receipt_prefix' => Setting::getValue('receipt_prefix', 'KWT'),
            'handover_prefix' => Setting::getValue('handover_prefix', 'ST'),
            'expense_prefix' => Setting::getValue('expense_prefix', 'EXP'),
        ];

        $immigrationOffices = ImmigrationOffice::orderBy('id')->get();

        return view('settings.index', compact('settings', 'immigrationOffices'));
    }

    public function users(): View
    {
        $users = User::orderByDesc('is_active')->orderBy('name')->get();

        return view('settings.users', compact('users'));
    }

    public function systemUpdate(AppUpdateService $updater): View
    {
        $updateStatus = $updater->getStatus();

        return view('settings.system-update', compact('updateStatus'));
    }

    public function updateTravel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'travel_name' => ['required', 'string', 'max:150'],
            'travel_tagline' => ['nullable', 'string', 'max:200'],
            'travel_address' => ['nullable', 'string', 'max:300'],
            'travel_phone' => ['nullable', 'string', 'max:50'],
            'travel_email' => ['nullable', 'email', 'max:150'],
            'travel_ppiu' => ['nullable', 'string', 'max:60'],
            'travel_website' => ['nullable', 'string', 'max:150'],
            'travel_social' => ['nullable', 'string', 'max:120'],
            'travel_brand_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'travel_logo' => ['nullable', 'image', 'max:2048'],
            'travel_header_image' => ['nullable', 'image', 'max:3072'],
            'travel_footer_image' => ['nullable', 'image', 'max:3072'],
            'ai_ocr_enabled' => ['nullable', 'boolean'],
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
            'siskopatuh_template' => ['nullable', 'file', 'max:10240', function ($attr, $value, $fail) {
                $ext = strtolower($value->getClientOriginalExtension());
                if (! in_array($ext, ['xlsm', 'xlsx'], true)) {
                    $fail('Template SISKOPATUH harus berformat .xlsm atau .xlsx.');
                }
            }],
            'travel_city' => ['nullable', 'string', 'max:100'],
            'travel_director_name' => ['nullable', 'string', 'max:150'],
            'travel_director_title' => ['nullable', 'string', 'max:100'],
            'travel_kemenag_office' => ['nullable', 'string', 'max:150'],
            'proxy_receiver_name' => ['nullable', 'string', 'max:150'],
            'proxy_receiver_birth' => ['nullable', 'string', 'max:120'],
            'proxy_receiver_address' => ['nullable', 'string', 'max:300'],
            'proxy_receiver_nik' => ['nullable', 'string', 'max:25'],
            'letter_last_seq' => ['nullable', 'integer', 'min:0'],
            'letter_branch_code' => ['nullable', 'string', 'max:30'],
            'letter_company_code' => ['nullable', 'string', 'max:30'],
            'letter_format_kemenag' => ['nullable', 'string', 'max:150'],
            'letter_format_kanim' => ['nullable', 'string', 'max:150'],
            'letter_format_spjj' => ['nullable', 'string', 'max:150'],
            'registration_prefix' => ['required', 'string', 'max:10'],
            'receipt_prefix' => ['required', 'string', 'max:10'],
            'handover_prefix' => ['required', 'string', 'max:10'],
            'expense_prefix' => ['required', 'string', 'max:10'],
        ]);

        unset($validated['travel_logo'], $validated['travel_header_image'], $validated['travel_footer_image'], $validated['siskopatuh_template'], $validated['ai_ocr_enabled'], $validated['gemini_api_key']);

        Setting::setValue('ai_ocr_enabled', $request->boolean('ai_ocr_enabled') ? '1' : '0');
        if ($request->filled('gemini_api_key')) {
            Setting::setValue('gemini_api_key', trim((string) $request->input('gemini_api_key')));
        }

        if ($request->hasFile('siskopatuh_template')) {
            $oldTpl = Setting::getValue('siskopatuh_template_path', '');
            if ($oldTpl) {
                Storage::disk('public')->delete($oldTpl);
            }
            $ext = strtolower($request->file('siskopatuh_template')->getClientOriginalExtension());
            $tplPath = $request->file('siskopatuh_template')->storeAs('templates', 'siskopatuh_template.' . $ext, 'public');
            Setting::setValue('siskopatuh_template_path', $tplPath);
        }

        foreach (['travel_logo' => 'travel_logo_path', 'travel_header_image' => 'travel_header_image_path', 'travel_footer_image' => 'travel_footer_image_path'] as $input => $settingKey) {
            if ($request->hasFile($input)) {
                $oldFile = Setting::getValue($settingKey, '');
                if ($oldFile) {
                    Storage::disk('public')->delete($oldFile);
                }
                $newPath = $request->file($input)->store('branding', 'public');
                Setting::setValue($settingKey, $newPath);
            }
        }

        foreach ($validated as $key => $val) {
            Setting::setValue($key, $val);
        }

        ActivityLogger::log(
            action: 'update',
            module: 'settings',
            description: 'Memperbarui profil travel & pengaturan prefix dokumen.',
            newValues: $validated
        );

        return redirect()->route('settings.index')->with('success', 'Pengaturan profil travel berhasil disimpan.');
    }

    public function storeImmigrationOffice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:400'],
        ]);

        $office = ImmigrationOffice::create([
            'name' => trim($validated['name']),
            'address' => $validated['address'] ? trim($validated['address']) : null,
            'is_active' => true,
        ]);

        ActivityLogger::log(
            action: 'create',
            module: 'settings',
            description: "Menambah daftar Kantor Imigrasi: {$office->name}.",
            subject: $office,
            newValues: $office->toArray()
        );

        return redirect()->route('settings.index')->with('success', 'Kantor Imigrasi berhasil ditambahkan.');
    }

    public function updateImmigrationOffice(Request $request, ImmigrationOffice $office): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:400'],
        ]);

        $old = $office->toArray();
        $office->update([
            'name' => trim($validated['name']),
            'address' => $validated['address'] ? trim($validated['address']) : null,
        ]);

        ActivityLogger::log(
            action: 'update',
            module: 'settings',
            description: "Memperbarui Kantor Imigrasi: {$office->name}.",
            subject: $office,
            oldValues: $old,
            newValues: $office->toArray()
        );

        return redirect()->route('settings.index')->with('success', 'Data Kantor Imigrasi berhasil diperbarui.');
    }

    public function destroyImmigrationOffice(ImmigrationOffice $office): RedirectResponse
    {
        $name = $office->name;
        $office->delete();

        ActivityLogger::log(
            action: 'delete',
            module: 'settings',
            description: "Menghapus Kantor Imigrasi: {$name}."
        );

        return redirect()->route('settings.index')->with('success', 'Kantor Imigrasi berhasil dihapus.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'is_active' => true,
        ]);

        ActivityLogger::log(
            action: 'create',
            module: 'users',
            description: "Menambah user admin baru: {$user->name} ({$user->email}).",
            subject: $user,
            newValues: $user->only(['name', 'email', 'role'])
        );

        return redirect()->route('users.index')->with('success', "User admin {$user->name} berhasil ditambahkan.");
    }

    public function toggleUser(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri yang sedang login.');
        }

        $old = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);

        ActivityLogger::log(
            action: 'update',
            module: 'users',
            description: ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan') . " akun user {$user->name}.",
            subject: $user,
            oldValues: $old,
            newValues: ['is_active' => $user->is_active]
        );

        return redirect()->route('users.index')->with('success', "Status user {$user->name} berhasil diubah.");
    }

    public function resetTransactionalData(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_text' => ['required', 'in:RESET'],
        ], [
            'confirm_text.in' => 'Ketik kata RESET (huruf besar semua) untuk mengonfirmasi pengosongan data.',
        ]);

        $tablesToTruncate = [
            'equipment_handover_items',
            'equipment_handovers',
            'payments',
            'package_expenses',
            'registration_package_histories',
            'registration_documents',
            'registration_equipments',
            'registrations',
            'pilgrim_passports',
            'pilgrims',
            'package_equipments',
            'packages',
            'purchase_invoice_items',
            'purchase_invoices',
            'suppliers',
            'inventory_ledgers',
            'stock_movements',
            'journal_lines',
            'journal_entries',
            'activity_logs',
        ];

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($tablesToTruncate as $table) {
                DB::table($table)->truncate();
            }

            // Reset stok & HPP rata-rata pada master equipment tanpa menghapus master-nya
            EquipmentItem::query()->update([
                'stock_qty' => 0,
                'avg_hpp' => 0,
            ]);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        // Bersihkan file upload transaksi
        foreach (['ktp', 'passports', 'handovers', 'payments', 'expenses', 'purchases', 'documents'] as $dir) {
            Storage::disk('public')->deleteDirectory($dir);
        }

        ActivityLogger::log(
            action: 'reset_data',
            module: 'settings',
            description: 'Mengosongkan seluruh data transaksi & operasional (mempertahankan data default: User, Pengaturan, COA, Jenis Pembayaran, Jenis Biaya, Master Dokumen, dan Master Equipment).'
        );

        return redirect()->route('settings.index')
            ->with('success', 'Seluruh data transaksi, jemaah, paket, faktur, inventori, jurnal, dan log lama berhasil dikosongkan. Data default tetap aman!');
    }

    public function checkSystemUpdate(AppUpdateService $updater): JsonResponse
    {
        abort_unless(Auth::user()?->role === 'admin', 403, 'Hanya Admin yang dapat memeriksa pembaruan sistem.');

        return response()->json($updater->checkForUpdates());
    }

    public function applySystemUpdate(AppUpdateService $updater): JsonResponse
    {
        abort_unless(Auth::user()?->role === 'admin', 403, 'Hanya Admin yang dapat memperbarui sistem.');

        return response()->json($updater->applyUpdate());
    }
}

