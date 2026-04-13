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
        if (Schema::hasTable('student_profiles')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                if (! Schema::hasColumn('student_profiles', 'student_id')) {
                    $table->string('student_id')->nullable()->after('user_id');
                }

                if (! Schema::hasColumn('student_profiles', 'program')) {
                    $table->string('program')->nullable()->after('faculty');
                }

                if (! Schema::hasColumn('student_profiles', 'bio')) {
                    $table->text('bio')->nullable()->after('program');
                }

                if (! Schema::hasColumn('student_profiles', 'linkedin_url')) {
                    $table->string('linkedin_url')->nullable()->after('bio');
                }

                if (! Schema::hasColumn('student_profiles', 'profile_photo_path')) {
                    $table->string('profile_photo_path')->nullable()->after('linkedin_url');
                }

                if (! Schema::hasColumn('student_profiles', 'created_at')) {
                    $table->timestamp('created_at')->nullable()->after('profile_photo_path');
                }

                if (! Schema::hasColumn('student_profiles', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });
        }

        if (Schema::hasTable('alumni_profiles')) {
            Schema::table('alumni_profiles', function (Blueprint $table) {
                if (! Schema::hasColumn('alumni_profiles', 'faculty')) {
                    $table->string('faculty')->nullable()->after('user_id');
                }

                if (! Schema::hasColumn('alumni_profiles', 'grad_year')) {
                    $table->year('grad_year')->nullable()->after('faculty');
                }

                if (! Schema::hasColumn('alumni_profiles', 'company')) {
                    $table->string('company')->nullable()->after('grad_year');
                }

                if (! Schema::hasColumn('alumni_profiles', 'current_company')) {
                    $table->string('current_company')->nullable()->after('company');
                }

                if (! Schema::hasColumn('alumni_profiles', 'location')) {
                    $table->string('location')->nullable()->after('industry');
                }

                if (! Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship')) {
                    $table->boolean('is_open_to_mentorship')->default(false)->after('location');
                }

                if (! Schema::hasColumn('alumni_profiles', 'profile_photo_path')) {
                    $table->string('profile_photo_path')->nullable()->after('linkedin_url');
                }

                if (! Schema::hasColumn('alumni_profiles', 'created_at')) {
                    $table->timestamp('created_at')->nullable()->after('profile_photo_path');
                }

                if (! Schema::hasColumn('alumni_profiles', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });
        }

        if (Schema::hasTable('employer_profiles')) {
            Schema::table('employer_profiles', function (Blueprint $table) {
                if (! Schema::hasColumn('employer_profiles', 'company_website')) {
                    $table->string('company_website')->nullable()->after('user_id');
                }

                if (! Schema::hasColumn('employer_profiles', 'industry')) {
                    $table->string('industry')->nullable()->after('company_website');
                }

                if (! Schema::hasColumn('employer_profiles', 'company_size')) {
                    $table->string('company_size')->nullable()->after('industry');
                }

                if (! Schema::hasColumn('employer_profiles', 'company_description')) {
                    $table->text('company_description')->nullable()->after('company_size');
                }

                if (! Schema::hasColumn('employer_profiles', 'verification_document_path')) {
                    $table->string('verification_document_path')->nullable()->after('company_description');
                }

                if (! Schema::hasColumn('employer_profiles', 'profile_photo_path')) {
                    $table->string('profile_photo_path')->nullable()->after('verification_document_path');
                }

                if (! Schema::hasColumn('employer_profiles', 'created_at')) {
                    $table->timestamp('created_at')->nullable()->after('profile_photo_path');
                }

                if (! Schema::hasColumn('employer_profiles', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally no-op to avoid dropping legacy environment columns.
    }
};
