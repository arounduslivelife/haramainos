<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('registrations', 'health_declaration')) {
            Schema::table('registrations', function (Blueprint $table) {
                $table->json('health_declaration')->nullable()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('registrations', 'health_declaration')) {
            Schema::table('registrations', function (Blueprint $table) {
                $table->dropColumn('health_declaration');
            });
        }
    }
};
