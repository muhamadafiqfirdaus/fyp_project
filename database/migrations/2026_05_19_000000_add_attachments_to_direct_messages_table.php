<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('direct_messages')) {
            return;
        }

        Schema::table('direct_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('direct_messages', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('body');
            }

            if (! Schema::hasColumn('direct_messages', 'attachment_original_name')) {
                $table->string('attachment_original_name')->nullable()->after('attachment_path');
            }

            if (! Schema::hasColumn('direct_messages', 'attachment_mime_type')) {
                $table->string('attachment_mime_type')->nullable()->after('attachment_original_name');
            }

            if (! Schema::hasColumn('direct_messages', 'attachment_size')) {
                $table->unsignedInteger('attachment_size')->nullable()->after('attachment_mime_type');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('direct_messages')) {
            return;
        }

        Schema::table('direct_messages', function (Blueprint $table): void {
            if (Schema::hasColumn('direct_messages', 'attachment_size')) {
                $table->dropColumn('attachment_size');
            }

            if (Schema::hasColumn('direct_messages', 'attachment_mime_type')) {
                $table->dropColumn('attachment_mime_type');
            }

            if (Schema::hasColumn('direct_messages', 'attachment_original_name')) {
                $table->dropColumn('attachment_original_name');
            }

            if (Schema::hasColumn('direct_messages', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
        });
    }
};
