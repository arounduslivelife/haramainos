<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE equipment_items MODIFY COLUMN item_type ENUM('stocked', 'document', 'non_stocked') NOT NULL DEFAULT 'stocked'");

        Schema::table('registration_equipments', function (Blueprint $table) {
            $table->boolean('is_submitted')->default(false)->after('extra_price');
            $table->string('file_path', 255)->nullable()->after('is_submitted');
            $table->timestamp('submitted_at')->nullable()->after('file_path');
            $table->foreignId('verified_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('registration_equipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['is_submitted', 'file_path', 'submitted_at', 'notes']);
        });

        DB::statement("ALTER TABLE equipment_items MODIFY COLUMN item_type ENUM('stocked', 'non_stocked') NOT NULL DEFAULT 'stocked'");
    }
};

