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
        if (! Schema::hasTable('mentorship_requests')) {
            return;
        }

        Schema::table('mentorship_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('mentorship_requests', 'request_message')) {
                $table->text('request_message')->nullable();
            }

            if (! Schema::hasColumn('mentorship_requests', 'responded_at')) {
                $table->timestamp('responded_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally no-op to preserve legacy compatibility.
    }
};

