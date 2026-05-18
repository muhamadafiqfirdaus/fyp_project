<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('alumni_profiles', function (Blueprint $table): void {
            if (! Schema::hasColumn('alumni_profiles', 'skills')) {
                $table->json('skills')->nullable()->after('industry');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alumni_profiles', function (Blueprint $table): void {
            if (Schema::hasColumn('alumni_profiles', 'skills')) {
                $table->dropColumn('skills');
            }
        });
    }
};
