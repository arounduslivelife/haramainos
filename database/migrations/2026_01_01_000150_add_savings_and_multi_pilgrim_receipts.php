<?php

use App\Models\ChartOfAccount;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pilgrims', function (Blueprint $table) {
            if (! Schema::hasColumn('pilgrims', 'savings_balance')) {
                $table->decimal('savings_balance', 15, 2)->default(0)->after('notes');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'payer_name')) {
                $table->string('payer_name', 150)->nullable()->after('receipt_no');
            }
            $table->unsignedBigInteger('registration_id')->nullable()->change();
            $table->string('payment_type', 30)->default('dp')->change();
        });

        if (! Schema::hasTable('payment_items')) {
            Schema::create('payment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->foreignId('pilgrim_id')->constrained('pilgrims')->cascadeOnDelete();
                $table->foreignId('registration_id')->nullable()->constrained('registrations')->nullOnDelete();
                $table->string('allocation_type', 20)->default('package'); // package | savings
                $table->decimal('amount', 15, 2);
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pilgrim_saving_ledgers')) {
            Schema::create('pilgrim_saving_ledgers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pilgrim_id')->constrained('pilgrims')->cascadeOnDelete();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $table->foreignId('registration_id')->nullable()->constrained('registrations')->nullOnDelete();
                $table->string('direction', 10); // in | out
                $table->decimal('amount', 15, 2);
                $table->decimal('balance_after', 15, 2);
                $table->string('description', 255);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Pastikan COA 2102 (Tabungan Jemaah) langsung tersedia di DB aktif
        $parent2100 = ChartOfAccount::where('code', '2100')->first();
        if ($parent2100) {
            ChartOfAccount::firstOrCreate(
                ['code' => '2102'],
                [
                    'name' => 'Tabungan Jemaah (Belum Pilih Paket)',
                    'type' => 'liability',
                    'normal_balance' => 'credit',
                    'is_folder' => false,
                    'parent_id' => $parent2100->id,
                    'is_system' => true,
                    'is_active' => true,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pilgrim_saving_ledgers');
        Schema::dropIfExists('payment_items');

        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'payer_name')) {
                $table->dropColumn('payer_name');
            }
        });

        Schema::table('pilgrims', function (Blueprint $table) {
            if (Schema::hasColumn('pilgrims', 'savings_balance')) {
                $table->dropColumn('savings_balance');
            }
        });
    }
};

