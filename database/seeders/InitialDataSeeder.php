<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use App\Models\DocumentType;
use App\Models\EquipmentItem;
use App\Models\ExpenseType;
use App\Models\ImmigrationOffice;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialDataSeeder extends Seeder
{
    public function run(array $options = []): void
    {
        $this->seedSettings($options);
        $this->seedDefaultAdmin($options);
        $coas = $this->seedChartOfAccounts();
        $this->seedPaymentMethods($coas);
        $this->seedExpenseTypes($coas);
        $this->seedDocumentTypes();
        $this->seedEquipmentItems();
        $this->seedImmigrationOffices();
    }

    protected function seedSettings(array $options): void
    {
        $defaults = [
            'travel_name' => $options['travel_name'] ?? 'HaramainOS Travel',
            'travel_address' => $options['travel_address'] ?? 'Indonesia',
            'travel_phone' => $options['travel_phone'] ?? '-',
            'travel_email' => $options['travel_email'] ?? 'info@haramainos.local',
            'travel_ppiu' => $options['travel_ppiu'] ?? '',
            'travel_website' => $options['travel_website'] ?? '',
            'travel_city' => $options['travel_city'] ?? '',
            'travel_director_name' => $options['travel_director_name'] ?? '',
            'travel_director_title' => $options['travel_director_title'] ?? 'Direktur Utama',
            'travel_kemenag_office' => $options['travel_kemenag_office'] ?? '',
            'proxy_receiver_name' => '',
            'proxy_receiver_birth' => '',
            'proxy_receiver_address' => '',
            'proxy_receiver_nik' => '',
            'registration_prefix' => 'REG',
            'receipt_prefix' => 'KWT',
            'handover_prefix' => 'ST',
            'expense_prefix' => 'EXP',
            'purchase_prefix' => 'PB',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    protected function seedDefaultAdmin(array $options): void
    {
        if (User::count() > 0 && empty($options['admin_email'])) {
            return;
        }

        $email = $options['admin_email'] ?? 'admin@haramainos.local';
        $name = $options['admin_name'] ?? 'Administrator';
        $password = $options['admin_password'] ?? 'admin123';

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }

    /**
     * @return array<string, ChartOfAccount>
     */
    protected function seedChartOfAccounts(): array
    {
        $map = [];

        $create = function (
            string $code,
            string $name,
            string $category,
            string $normalBalance,
            bool $isHeader = false,
            ?string $parentCode = null,
            bool $isSystem = true
        ) use (&$map): ChartOfAccount {
            $coa = ChartOfAccount::firstOrCreate(
                ['code' => $code],
                [
                    'parent_id' => $parentCode ? ($map[$parentCode]->id ?? null) : null,
                    'name' => $name,
                    'category' => $category,
                    'normal_balance' => $normalBalance,
                    'is_header' => $isHeader,
                    'is_system' => $isSystem,
                    'is_active' => true,
                ]
            );

            $map[$code] = $coa;

            return $coa;
        };

        // 1. ASET
        $create('1000', 'Aset', 'asset', 'debit', true, null);
        $create('1100', 'Kas & Bank', 'asset', 'debit', true, '1000');
        $create('1101', 'Kas Tunai', 'asset', 'debit', false, '1100');
        $create('1102', 'Bank BRI', 'asset', 'debit', false, '1100', false);
        $create('1103', 'Bank BSI', 'asset', 'debit', false, '1100', false);
        $create('1104', 'Bank Mandiri', 'asset', 'debit', false, '1100', false);
        $create('1200', 'Piutang', 'asset', 'debit', true, '1000');
        $create('1201', 'Piutang Jemaah', 'asset', 'debit', false, '1200');
        $create('1300', 'Persediaan', 'asset', 'debit', true, '1000');
        $create('1301', 'Persediaan Perlengkapan Umroh', 'asset', 'debit', false, '1300');

        // 2. KEWAJIBAN
        $create('2000', 'Kewajiban / Utang', 'liability', 'credit', true, null);
        $create('2100', 'Uang Muka Jemaah', 'liability', 'credit', true, '2000');
        $create('2101', 'Uang Muka Jemaah (DP & Cicilan)', 'liability', 'credit', false, '2100');
        $create('2102', 'Tabungan Jemaah (Belum Pilih Paket)', 'liability', 'credit', false, '2100');
        $create('2200', 'Utang Usaha', 'liability', 'credit', true, '2000');
        $create('2201', 'Utang Vendor / Maskapai / Hotel', 'liability', 'credit', false, '2200');

        // 3. EKUITAS
        $create('3000', 'Modal / Ekuitas', 'equity', 'credit', true, null);
        $create('3101', 'Modal Awal', 'equity', 'credit', false, '3000');
        $create('3201', 'Laba Ditahan', 'equity', 'credit', false, '3000');

        // 4. PENDAPATAN
        $create('4000', 'Pendapatan', 'revenue', 'credit', true, null);
        $create('4101', 'Pendapatan Paket Umroh', 'revenue', 'credit', false, '4000');
        $create('4102', 'Pendapatan Paket Haji', 'revenue', 'credit', false, '4000');
        $create('4103', 'Pendapatan Upgrade Kamar & Add-on', 'revenue', 'credit', false, '4000');
        $create('4201', 'Pendapatan Lain-lain', 'revenue', 'credit', false, '4000', false);

        // 5. HPP & BEBAN
        $create('5000', 'HPP & Beban', 'expense', 'debit', true, null);
        $create('5100', 'Biaya Langsung Paket (HPP)', 'expense', 'debit', true, '5000');
        $create('5101', 'HPP Perlengkapan Jemaah', 'expense', 'debit', false, '5100');
        $create('5102', 'Biaya Tiket Pesawat', 'expense', 'debit', false, '5100', false);
        $create('5103', 'Biaya Hotel Makkah & Madinah', 'expense', 'debit', false, '5100', false);
        $create('5104', 'Biaya Visa Umroh', 'expense', 'debit', false, '5100', false);
        $create('5105', 'Biaya Muthowif & Pembimbing', 'expense', 'debit', false, '5100', false);
        $create('5106', 'Biaya Transportasi & Bus Saudi', 'expense', 'debit', false, '5100', false);
        $create('5107', 'Biaya Handling, Lounge & Manasik', 'expense', 'debit', false, '5100', false);
        $create('5200', 'Beban Operasional Kantor', 'expense', 'debit', true, '5000');
        $create('5201', 'Beban Gaji & Komisi', 'expense', 'debit', false, '5200', false);
        $create('5202', 'Beban Operasional & Utilitas Kantor', 'expense', 'debit', false, '5200', false);
        $create('5203', 'Beban Pemasaran & Promosi', 'expense', 'debit', false, '5200', false);

        return $map;
    }

    /**
     * @param array<string, ChartOfAccount> $coas
     */
    protected function seedPaymentMethods(array $coas): void
    {
        $methods = [
            ['name' => 'Kas Tunai', 'coa' => '1101'],
            ['name' => 'Transfer Bank BRI', 'coa' => '1102'],
            ['name' => 'Transfer Bank BSI', 'coa' => '1103'],
            ['name' => 'Transfer Bank Mandiri', 'coa' => '1104'],
        ];

        foreach ($methods as $m) {
            if (! isset($coas[$m['coa']])) {
                continue;
            }
            PaymentMethod::firstOrCreate(
                ['name' => $m['name']],
                ['coa_id' => $coas[$m['coa']]->id, 'is_active' => true]
            );
        }
    }

    /**
     * @param array<string, ChartOfAccount> $coas
     */
    protected function seedExpenseTypes(array $coas): void
    {
        $types = [
            ['name' => 'Tiket Pesawat', 'coa' => '5102'],
            ['name' => 'Hotel Makkah & Madinah', 'coa' => '5103'],
            ['name' => 'Visa Umroh', 'coa' => '5104'],
            ['name' => 'Muthowif & Pembimbing', 'coa' => '5105'],
            ['name' => 'Transportasi & Bus Saudi', 'coa' => '5106'],
            ['name' => 'Handling, Lounge & Manasik', 'coa' => '5107'],
        ];

        foreach ($types as $t) {
            if (! isset($coas[$t['coa']])) {
                continue;
            }
            ExpenseType::firstOrCreate(
                ['name' => $t['name']],
                ['coa_id' => $coas[$t['coa']]->id, 'is_active' => true]
            );
        }
    }

    protected function seedDocumentTypes(): void
    {
        $docs = [
            ['name' => 'KTP', 'is_required' => true],
            ['name' => 'Kartu Keluarga (KK)', 'is_required' => true],
            ['name' => 'Paspor Asli', 'is_required' => true],
            ['name' => 'Buku Nikah / Akta Lahir', 'is_required' => false],
            ['name' => 'Sertifikat Vaksin Meningitis', 'is_required' => true],
            ['name' => 'Sertifikat Vaksin Polio', 'is_required' => true],
            ['name' => 'Pas Foto 4x6 (Background Putih)', 'is_required' => true],
            ['name' => 'Visa Umroh', 'is_required' => true],
        ];

        foreach ($docs as $doc) {
            DocumentType::firstOrCreate(
                ['name' => $doc['name']],
                ['is_required' => $doc['is_required'], 'is_active' => true]
            );
        }
    }

    protected function seedEquipmentItems(): void
    {
        $items = [
            // Perlengkapan Umum (Pria & Wanita)
            ['code' => 'EQ-001', 'name' => 'Koper Besar', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'EQ-002', 'name' => 'Koper Kecil', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'EQ-005', 'name' => 'Syal', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'EQ-006', 'name' => 'Buku Panduan', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'EQ-007', 'name' => 'Tas Sandal', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'EQ-008', 'name' => 'Penanda Koper', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'EQ-009', 'name' => 'Cover Koper', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'EQ-010', 'name' => 'Tas Paspor', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'EQ-018', 'name' => 'ID Card', 'item_type' => 'stocked', 'target_gender' => 'all', 'selling_price' => 0],

            // Perlengkapan Khusus Pria
            ['code' => 'EQ-003', 'name' => 'Kain Ihram', 'item_type' => 'stocked', 'target_gender' => 'L', 'selling_price' => 0],
            ['code' => 'EQ-011', 'name' => 'Sabuk Ihram', 'item_type' => 'stocked', 'target_gender' => 'L', 'selling_price' => 0],
            ['code' => 'EQ-012', 'name' => 'Kain Batik Pria', 'item_type' => 'stocked', 'target_gender' => 'L', 'selling_price' => 0],
            ['code' => 'EQ-013', 'name' => 'Peci', 'item_type' => 'stocked', 'target_gender' => 'L', 'selling_price' => 0],

            // Perlengkapan Khusus Wanita
            ['code' => 'EQ-004', 'name' => 'Kerudung Maroon', 'item_type' => 'stocked', 'target_gender' => 'P', 'selling_price' => 0],
            ['code' => 'EQ-014', 'name' => 'Kain Batik Wanita', 'item_type' => 'stocked', 'target_gender' => 'P', 'selling_price' => 0],
            ['code' => 'EQ-015', 'name' => 'Sarung Tangan', 'item_type' => 'stocked', 'target_gender' => 'P', 'selling_price' => 0],
            ['code' => 'EQ-016', 'name' => 'Kerudung Ihram Hitam', 'item_type' => 'stocked', 'target_gender' => 'P', 'selling_price' => 0],
            ['code' => 'EQ-017', 'name' => 'Kerudung Ihram Putih', 'item_type' => 'stocked', 'target_gender' => 'P', 'selling_price' => 0],

            // Dokumen Persyaratan (Include Harga Paket)
            ['code' => 'DOC-KTP', 'name' => 'KTP', 'item_type' => 'document', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'DOC-KK', 'name' => 'Kartu Keluarga (KK)', 'item_type' => 'document', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'DOC-PASPOR', 'name' => 'Paspor', 'item_type' => 'document', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'DOC-MAHRAM', 'name' => 'Buku Nikah / Akta Lahir', 'item_type' => 'document', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'DOC-VAKSIN', 'name' => 'Sertifikat Vaksin Meningitis', 'item_type' => 'document', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'DOC-POLIO', 'name' => 'Sertifikat Vaksin Polio', 'item_type' => 'document', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'DOC-FOTO', 'name' => 'Pas Foto 4x6 (Background Putih)', 'item_type' => 'document', 'target_gender' => 'all', 'selling_price' => 0],
            ['code' => 'DOC-VISA', 'name' => 'Visa Umroh', 'item_type' => 'document', 'target_gender' => 'all', 'selling_price' => 0],

            // Komponen Upgradable (Kamar / Layanan Tambahan)
            ['code' => 'ADD-TRIPLE', 'name' => 'Upgrade Kamar Triple', 'item_type' => 'non_stocked', 'target_gender' => 'all', 'selling_price' => 2500000],
            ['code' => 'ADD-DOUBLE', 'name' => 'Upgrade Kamar Double', 'item_type' => 'non_stocked', 'target_gender' => 'all', 'selling_price' => 4500000],
        ];

        foreach ($items as $item) {
            EquipmentItem::firstOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'item_type' => $item['item_type'],
                    'target_gender' => $item['target_gender'],
                    'stock_qty' => 0,
                    'avg_hpp' => 0,
                    'selling_price' => $item['selling_price'],
                    'is_active' => true,
                ]
            );
        }
    }

    protected function seedImmigrationOffices(): void
    {
        $offices = [
            'Kepala Kantor Imigrasi Kelas II Non TPI Tegal',
            'Kepala Kantor Imigrasi Kelas I Non TPI Tasikmalaya',
            'Kepala Kantor Imigrasi Kelas I Cirebon',
        ];

        foreach ($offices as $name) {
            ImmigrationOffice::firstOrCreate(
                ['name' => $name],
                ['address' => null, 'is_active' => true]
            );
        }
    }
}

