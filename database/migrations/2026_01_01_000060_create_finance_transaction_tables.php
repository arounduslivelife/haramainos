<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 50)->unique();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->enum('payment_type', ['dp', 'installment', 'full'])->default('dp')->index();
            $table->date('payment_date')->index();
            $table->decimal('amount', 15, 2);
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('proof_photo_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('package_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_no', 50)->unique();
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->foreignId('expense_type_id')->constrained('expense_types')->restrictOnDelete();
            $table->date('expense_date')->index();
            $table->decimal('amount', 15, 2);
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('vendor_name', 150)->nullable();
            $table->string('proof_photo_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_expenses');
        Schema::dropIfExists('payments');
    }
};

