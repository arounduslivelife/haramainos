<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $openPackageIds = DB::table('packages')
            ->where('status', 'open')
            ->pluck('id')
            ->all();

        if (! empty($openPackageIds)) {
            DB::table('registrations')
                ->whereIn('package_id', $openPackageIds)
                ->where('status', 'departed')
                ->update(['status' => 'active', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Data sync migration — no destructive rollback needed.
    }
};
