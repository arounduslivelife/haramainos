<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_items', function (Blueprint $table) {
            $table->enum('target_gender', ['all', 'L', 'P'])->default('all')->after('item_type');
        });

        Schema::table('package_equipments', function (Blueprint $table) {
            $table->enum('target_gender', ['all', 'L', 'P'])->default('all')->after('default_qty');
        });
    }

    public function down(): void
    {
        Schema::table('package_equipments', function (Blueprint $table) {
            $table->dropColumn('target_gender');
        });

        Schema::table('equipment_items', function (Blueprint $table) {
            $table->dropColumn('target_gender');
        });
    }
};

