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
        if (! Schema::hasTable('mentorship_messages')) {
            return;
        }

        Schema::table('mentorship_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('mentorship_messages', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('message');
            }

            if (! Schema::hasColumn('mentorship_messages', 'attachment_original_name')) {
                $table->string('attachment_original_name')->nullable()->after('attachment_path');
            }

            if (! Schema::hasColumn('mentorship_messages', 'attachment_mime_type')) {
                $table->string('attachment_mime_type')->nullable()->after('attachment_original_name');
            }

            if (! Schema::hasColumn('mentorship_messages', 'attachment_size')) {
                $table->unsignedInteger('attachment_size')->nullable()->after('attachment_mime_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('mentorship_messages')) {
            return;
        }

        Schema::table('mentorship_messages', function (Blueprint $table): void {
            if (Schema::hasColumn('mentorship_messages', 'attachment_size')) {
                $table->dropColumn('attachment_size');
            }

            if (Schema::hasColumn('mentorship_messages', 'attachment_mime_type')) {
                $table->dropColumn('attachment_mime_type');
            }

            if (Schema::hasColumn('mentorship_messages', 'attachment_original_name')) {
                $table->dropColumn('attachment_original_name');
            }

            if (Schema::hasColumn('mentorship_messages', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
        });
    }
};
