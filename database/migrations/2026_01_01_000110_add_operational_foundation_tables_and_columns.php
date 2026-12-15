<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('immigration_offices')) {
            Schema::create('immigration_offices', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160);
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('packages', function (Blueprint $table) {
            if (! Schema::hasColumn('packages', 'hotel_makkah')) {
                $table->string('hotel_makkah', 150)->nullable()->after('default_room_type');
                $table->string('hotel_madinah', 150)->nullable()->after('hotel_makkah');
                $table->string('tour_leader_name', 120)->nullable()->after('hotel_madinah');
                $table->string('tour_leader_phone', 40)->nullable()->after('tour_leader_name');
                $table->string('muthawif_name', 120)->nullable()->after('tour_leader_phone');
                $table->string('muthawif_phone', 40)->nullable()->after('muthawif_name');
                $table->string('pic_phone', 40)->nullable()->after('muthawif_phone');
            }
        });

        Schema::table('pilgrims', function (Blueprint $table) {
            if (! Schema::hasColumn('pilgrims', 'marital_status')) {
                $table->string('marital_status', 30)->nullable()->after('occupation');
                $table->string('education', 30)->nullable()->after('marital_status');
                $table->string('nationality', 10)->default('WNI')->after('education');
                $table->string('province', 100)->nullable()->after('address');
                $table->string('city', 100)->nullable()->after('province');
                $table->string('district', 100)->nullable()->after('city');
                $table->string('village', 100)->nullable()->after('district');
                $table->string('home_phone', 40)->nullable()->after('phone');
                $table->string('vaccine_status', 30)->default('belum')->after('medical_history');
                $table->string('vaccine_doses', 80)->nullable()->after('vaccine_status');
                $table->date('vaccine_date')->nullable()->after('vaccine_doses');
                $table->date('vaccine_expiry_date')->nullable()->after('vaccine_date');
                $table->string('vaccine_certificate_no', 80)->nullable()->after('vaccine_expiry_date');
            }
        });

        Schema::table('pilgrim_passports', function (Blueprint $table) {
            if (! Schema::hasColumn('pilgrim_passports', 'passport_name')) {
                $table->string('passport_name', 150)->nullable()->after('passport_number');
            }
        });

        Schema::table('registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('registrations', 'room_number')) {
                $table->string('room_number', 30)->nullable()->after('room_type');
                $table->string('seat_number', 20)->nullable()->after('room_number');
                $table->string('seat_relation', 60)->nullable()->after('seat_number');
                $table->string('luggage_number', 30)->nullable()->after('seat_relation');
                $table->boolean('easy_passport_batch')->default(false)->after('luggage_number');
            }
        });

        Schema::table('registration_equipments', function (Blueprint $table) {
            if (! Schema::hasColumn('registration_equipments', 'printed_name')) {
                $table->string('printed_name', 150)->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('immigration_offices');

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'hotel_makkah', 'hotel_madinah', 'tour_leader_name',
                'tour_leader_phone', 'muthawif_name', 'muthawif_phone', 'pic_phone',
            ]);
        });

        Schema::table('pilgrims', function (Blueprint $table) {
            $table->dropColumn([
                'marital_status', 'education', 'nationality',
                'province', 'city', 'district', 'village', 'home_phone',
                'vaccine_status', 'vaccine_doses', 'vaccine_date', 'vaccine_expiry_date', 'vaccine_certificate_no',
            ]);
        });

        Schema::table('pilgrim_passports', function (Blueprint $table) {
            $table->dropColumn('passport_name');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn([
                'room_number', 'seat_number', 'seat_relation', 'luggage_number', 'easy_passport_batch',
            ]);
        });

        Schema::table('registration_equipments', function (Blueprint $table) {
            $table->dropColumn('printed_name');
        });
    }
};

