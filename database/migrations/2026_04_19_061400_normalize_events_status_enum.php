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
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasTable('events') || ! Schema::hasColumn('events', 'status')) {
            return;
        }

        DB::statement("
            ALTER TABLE `events`
            MODIFY `status` ENUM(
                'upcoming',
                'ongoing',
                'completed',
                'cancelled',
                'draft',
                'published'
            ) NOT NULL DEFAULT 'draft'
        ");

        DB::statement("
            UPDATE `events`
            SET `status` = CASE
                WHEN `status` IN ('upcoming', 'ongoing', 'completed') THEN 'published'
                WHEN `status` = 'cancelled' THEN 'cancelled'
                WHEN `status` IN ('draft', 'published') THEN `status`
                ELSE 'draft'
            END
        ");

        DB::statement("
            ALTER TABLE `events`
            MODIFY `status` ENUM('draft', 'published', 'cancelled')
            NOT NULL DEFAULT 'draft'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasTable('events') || ! Schema::hasColumn('events', 'status')) {
            return;
        }

        DB::statement("
            ALTER TABLE `events`
            MODIFY `status` ENUM('upcoming', 'ongoing', 'completed', 'cancelled')
            NOT NULL DEFAULT 'upcoming'
        ");
    }
};
