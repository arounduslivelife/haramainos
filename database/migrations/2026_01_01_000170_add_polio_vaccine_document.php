<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Pastikan DOC-POLIO ada di master equipment_items
        $polioId = DB::table('equipment_items')->where('code', 'DOC-POLIO')->value('id');
        if (! $polioId) {
            $polioId = DB::table('equipment_items')->insertGetId([
                'code' => 'DOC-POLIO',
                'name' => 'Sertifikat Vaksin Polio',
                'item_type' => 'document',
                'target_gender' => 'all',
                'stock_qty' => 0,
                'avg_hpp' => 0,
                'selling_price' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Pastikan juga ada di tabel legacy document_types (jika tabel tersedia)
        if (DB::getSchemaBuilder()->hasTable('document_types')) {
            $exists = DB::table('document_types')->where('name', 'Sertifikat Vaksin Polio')->exists();
            if (! $exists) {
                DB::table('document_types')->insert([
                    'name' => 'Sertifikat Vaksin Polio',
                    'is_required' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 3. Tambahkan baris DOC-POLIO ke seluruh registrasi yang sudah ada agar muncul di checklist
        $existingRegIds = DB::table('registration_equipments')
            ->where('equipment_item_id', $polioId)
            ->pluck('registration_id')
            ->all();

        $regIds = DB::table('registrations')
            ->when(! empty($existingRegIds), fn ($q) => $q->whereNotIn('id', $existingRegIds))
            ->pluck('id');

        $batch = [];
        foreach ($regIds as $regId) {
            $batch[] = [
                'registration_id' => $regId,
                'equipment_item_id' => $polioId,
                'ownership' => 'self',
                'qty_required' => 1,
                'qty_handed_over' => 0,
                'unit_hpp' => 0,
                'extra_price' => 0,
                'is_submitted' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 200) {
                DB::table('registration_equipments')->insert($batch);
                $batch = [];
            }
        }

        if (! empty($batch)) {
            DB::table('registration_equipments')->insert($batch);
        }
    }

    public function down(): void
    {
        $polioId = DB::table('equipment_items')->where('code', 'DOC-POLIO')->value('id');
        if ($polioId) {
            DB::table('registration_equipments')->where('equipment_item_id', $polioId)->delete();
            DB::table('equipment_items')->where('id', $polioId)->delete();
        }
        if (DB::getSchemaBuilder()->hasTable('document_types')) {
            DB::table('document_types')->where('name', 'Sertifikat Vaksin Polio')->delete();
        }
    }
};
