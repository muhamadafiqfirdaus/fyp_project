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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name')->nullable()->after('name');
            }

            if (! Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name')->nullable()->after('first_name');
            }

            if (! Schema::hasColumn('users', 'graduation_year')) {
                $table->unsignedSmallInteger('graduation_year')->nullable()->after('status');
            }

            if (! Schema::hasColumn('users', 'company_name')) {
                $table->string('company_name')->nullable()->after('graduation_year');
            }

            if (! Schema::hasColumn('users', 'support_document_path')) {
                $table->string('support_document_path')->nullable()->after('company_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'support_document_path')) {
                $table->dropColumn('support_document_path');
            }

            if (Schema::hasColumn('users', 'company_name')) {
                $table->dropColumn('company_name');
            }

            if (Schema::hasColumn('users', 'graduation_year')) {
                $table->dropColumn('graduation_year');
            }

            if (Schema::hasColumn('users', 'last_name')) {
                $table->dropColumn('last_name');
            }

            if (Schema::hasColumn('users', 'first_name')) {
                $table->dropColumn('first_name');
            }
        });
    }
};
