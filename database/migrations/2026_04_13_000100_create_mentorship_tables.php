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
            Schema::create('mentorship_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('student_id')->index();
                $table->unsignedInteger('alumni_id')->index();
                $table->string('status', 20)->default('pending');
                $table->text('request_message')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'alumni_id', 'status'], 'mentorship_requests_lookup_idx');
            });
        }

        if (! Schema::hasTable('mentorship_messages')) {
            Schema::create('mentorship_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('mentorship_request_id')->index();
                $table->unsignedInteger('sender_id')->index();
                $table->text('message');
                $table->timestamps();

                $table->index(['mentorship_request_id', 'created_at'], 'mentorship_messages_thread_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mentorship_messages');
        Schema::dropIfExists('mentorship_requests');
    }
};
