<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 50)->unique();
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->foreignId('pilgrim_id')->constrained('pilgrims')->restrictOnDelete();
            $table->foreignId('pilgrim_passport_id')->nullable()->constrained('pilgrim_passports')->nullOnDelete();
            $table->string('room_type', 40)->default('quad');
            $table->decimal('base_price', 15, 2)->default(0);
            $table->decimal('addon_total', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_price', 15, 2)->default(0);
            $table->decimal('total_paid', 15, 2)->default(0);
            $table->decimal('remaining_balance', 15, 2)->default(0);
            $table->enum('payment_status', ['unpaid', 'dp', 'partial', 'paid'])->default('unpaid')->index();
            $table->enum('equipment_status', ['pending', 'partial', 'completed'])->default('pending')->index();
            $table->enum('status', ['active', 'departed'])->default('active')->index();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('registration_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('equipment_item_id')->constrained('equipment_items')->restrictOnDelete();
            $table->enum('ownership', ['company', 'self'])->default('company');
            $table->unsignedInteger('qty_required')->default(1);
            $table->unsignedInteger('qty_handed_over')->default(0);
            $table->decimal('unit_hpp', 15, 2)->default(0);
            $table->decimal('extra_price', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('registration_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types')->restrictOnDelete();
            $table->boolean('is_submitted')->default(false);
            $table->string('file_path', 255)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['registration_id', 'document_type_id']);
        });

        Schema::create('registration_package_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('old_package_id')->constrained('packages')->restrictOnDelete();
            $table->foreignId('new_package_id')->constrained('packages')->restrictOnDelete();
            $table->decimal('old_total_price', 15, 2)->default(0);
            $table->decimal('new_total_price', 15, 2)->default(0);
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('equipment_handovers', function (Blueprint $table) {
            $table->id();
            $table->string('handover_no', 50)->unique();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->dateTime('handover_date')->index();
            $table->foreignId('handed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('receiver_name', 150)->nullable();
            $table->string('photo_path', 255);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_handover_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_handover_id')->constrained('equipment_handovers')->cascadeOnDelete();
            $table->foreignId('registration_equipment_id')->constrained('registration_equipments')->cascadeOnDelete();
            $table->foreignId('equipment_item_id')->constrained('equipment_items')->restrictOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_hpp_snapshot', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_handover_items');
        Schema::dropIfExists('equipment_handovers');
        Schema::dropIfExists('registration_package_histories');
        Schema::dropIfExists('registration_documents');
        Schema::dropIfExists('registration_equipments');
        Schema::dropIfExists('registrations');
    }
};

