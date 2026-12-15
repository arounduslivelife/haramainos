<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('registrations', 'kemenhaj_id')) {
                $table->string('kemenhaj_id', 60)->nullable()->after('luggage_number');
                $table->boolean('id_card_checked')->default(false)->after('kemenhaj_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['kemenhaj_id', 'id_card_checked']);
        });
    }
};

