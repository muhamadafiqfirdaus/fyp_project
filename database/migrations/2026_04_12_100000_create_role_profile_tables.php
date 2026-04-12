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
        if (! Schema::hasTable('student_profiles')) {
            Schema::create('student_profiles', function (Blueprint $table) {
                $table->increments('profile_id');
                $table->unsignedInteger('user_id')->unique();
                $table->string('student_id')->nullable();
                $table->string('faculty')->nullable();
                $table->string('program')->nullable();
                $table->text('bio')->nullable();
                $table->string('linkedin_url')->nullable();
                $table->string('profile_photo_path')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('alumni_profiles')) {
            Schema::create('alumni_profiles', function (Blueprint $table) {
                $table->increments('profile_id');
                $table->unsignedInteger('user_id')->unique();
                $table->string('faculty')->nullable();
                $table->year('grad_year')->nullable();
                $table->string('company')->nullable();
                $table->string('current_company')->nullable();
                $table->string('job_title')->nullable();
                $table->string('industry')->nullable();
                $table->string('location')->nullable();
                $table->boolean('is_open_to_mentorship')->default(false);
                $table->text('bio')->nullable();
                $table->string('linkedin_url')->nullable();
                $table->string('profile_photo_path')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employer_profiles')) {
            Schema::create('employer_profiles', function (Blueprint $table) {
                $table->increments('profile_id');
                $table->unsignedInteger('user_id')->unique();
                $table->string('company_website')->nullable();
                $table->string('industry')->nullable();
                $table->string('company_size')->nullable();
                $table->text('company_description')->nullable();
                $table->string('verification_document_path')->nullable();
                $table->string('profile_photo_path')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employer_profiles');
        Schema::dropIfExists('alumni_profiles');
        Schema::dropIfExists('student_profiles');
    }
};
