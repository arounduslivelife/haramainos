<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pilgrims', function (Blueprint $table) {
            $table->string('occupation', 100)->nullable()->after('phone');
            $table->string('father_name', 150)->nullable()->after('occupation');
            $table->string('mother_name', 150)->nullable()->after('father_name');
            $table->string('grandfather_name', 150)->nullable()->after('mother_name');
            $table->string('haji_history', 30)->default('belum')->after('grandfather_name');
            $table->string('umroh_history', 30)->default('belum')->after('haji_history');
            $table->text('medical_history')->nullable()->after('umroh_history');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('mahrom_name', 150)->nullable()->after('room_type');
            $table->string('mahrom_relation', 50)->nullable()->after('mahrom_name');
            $table->boolean('needs_wheelchair')->default(false)->after('mahrom_relation');
            $table->string('referral_source', 60)->nullable()->after('needs_wheelchair');
            $table->string('referral_name', 150)->nullable()->after('referral_source');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn([
                'mahrom_name',
                'mahrom_relation',
                'needs_wheelchair',
                'referral_source',
                'referral_name',
            ]);
        });

        Schema::table('pilgrims', function (Blueprint $table) {
            $table->dropColumn([
                'occupation',
                'father_name',
                'mother_name',
                'grandfather_name',
                'haji_history',
                'umroh_history',
                'medical_history',
            ]);
        });
    }
};

