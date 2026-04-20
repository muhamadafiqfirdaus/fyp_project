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
        if (! Schema::hasTable('events') || ! Schema::hasColumn('events', 'event_date')) {
            return;
        }

        DB::statement('
            ALTER TABLE `events`
            MODIFY `event_date` DATETIME NULL DEFAULT NULL
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('events') || ! Schema::hasColumn('events', 'event_date')) {
            return;
        }

        DB::statement('
            UPDATE `events`
            SET `event_date` = COALESCE(`event_date`, `starts_at`, NOW())
            WHERE `event_date` IS NULL
        ');

        DB::statement('
            ALTER TABLE `events`
            MODIFY `event_date` DATETIME NOT NULL
        ');
    }
};
