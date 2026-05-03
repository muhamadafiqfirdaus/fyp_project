<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (
            ! Schema::hasTable('mentorship_requests')
            || ! Schema::hasColumn('mentorship_requests', 'status')
            || DB::connection()->getDriverName() !== 'mysql'
        ) {
            return;
        }

        DB::statement(
            "ALTER TABLE `mentorship_requests` MODIFY `status` VARCHAR(32) NOT NULL DEFAULT 'pending'"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            ! Schema::hasTable('mentorship_requests')
            || ! Schema::hasColumn('mentorship_requests', 'status')
            || DB::connection()->getDriverName() !== 'mysql'
        ) {
            return;
        }

        DB::statement(
            "ALTER TABLE `mentorship_requests` MODIFY `status` VARCHAR(20) NOT NULL DEFAULT 'pending'"
        );
    }
};
