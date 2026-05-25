<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('alumni_profiles', 'highest_level_key')) {
            return;
        }

        Schema::table('alumni_profiles', function (Blueprint $table): void {
            $table->string('highest_level_key', 50)->nullable()->after('is_open_to_mentorship');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('alumni_profiles', 'highest_level_key')) {
            return;
        }

        Schema::table('alumni_profiles', function (Blueprint $table): void {
            $table->dropColumn('highest_level_key');
        });
    }
};
