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
        if (! Schema::hasTable('points_logs')) {
            Schema::create('points_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->index();
                $table->integer('points');
                $table->string('action', 100);
                $table->string('context_key', 191)->nullable();
                $table->date('awarded_on');
                $table->string('description')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'action', 'context_key', 'awarded_on'], 'points_logs_unique_daily_action');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('points_logs');
    }
};
