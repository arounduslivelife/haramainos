<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->enum('type', ['umroh', 'haji'])->default('umroh');
            $table->date('departure_date')->index();
            $table->date('return_date')->nullable();
            $table->unsignedInteger('quota')->default(45);
            $table->decimal('base_price', 15, 2)->default(0);
            $table->enum('default_room_type', ['quad', 'triple', 'double'])->default('quad');
            $table->enum('status', ['open', 'departed', 'completed'])->default('open')->index();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->enum('item_type', ['stocked', 'non_stocked'])->default('stocked')->index();
            $table->integer('stock_qty')->default(0);
            $table->decimal('avg_hpp', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('package_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('equipment_item_id')->constrained('equipment_items')->restrictOnDelete();
            $table->boolean('is_default_included')->default(true);
            $table->unsignedInteger('default_qty')->default(1);
            $table->timestamps();

            $table->unique(['package_id', 'equipment_item_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_item_id')->constrained('equipment_items')->restrictOnDelete();
            $table->enum('movement_type', ['purchase_in', 'handover_out', 'adjustment'])->index();
            $table->integer('qty');
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->decimal('avg_hpp_after', 15, 2)->default(0);
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->date('movement_date')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expense_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('coa_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_types');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('package_equipments');
        Schema::dropIfExists('equipment_items');
        Schema::dropIfExists('packages');
    }
};

