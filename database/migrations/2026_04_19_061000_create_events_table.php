<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table): void {
                if (! Schema::hasColumn('events', 'mode')) {
                    $table->enum('mode', ['online', 'offline'])->nullable()->after('description');
                }

                if (! Schema::hasColumn('events', 'starts_at')) {
                    $table->dateTime('starts_at')->nullable()->after('mode');
                }

                if (! Schema::hasColumn('events', 'ends_at')) {
                    $table->dateTime('ends_at')->nullable()->after('starts_at');
                }

                if (! Schema::hasColumn('events', 'capacity')) {
                    $table->unsignedInteger('capacity')->nullable()->after('ends_at');
                }

                if (! Schema::hasColumn('events', 'meeting_url')) {
                    $table->string('meeting_url')->nullable()->after('location');
                }

                if (! Schema::hasColumn('events', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable()->after('location');
                }

                if (! Schema::hasColumn('events', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
                }

                if (! Schema::hasColumn('events', 'poster_path')) {
                    $table->string('poster_path')->nullable()->after('meeting_url');
                }

                if (! Schema::hasColumn('events', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });

            if (Schema::hasColumn('events', 'event_date')) {
                DB::table('events')
                    ->whereNull('starts_at')
                    ->update(['starts_at' => DB::raw('event_date')]);
            }

            if (Schema::hasColumn('events', 'max_capacity')) {
                DB::table('events')
                    ->whereNull('capacity')
                    ->update(['capacity' => DB::raw('max_capacity')]);
            }

            DB::table('events')->whereNull('mode')->update(['mode' => 'offline']);
            DB::table('events')->whereNull('status')->update(['status' => 'draft']);

            return;
        }

        Schema::create('events', function (Blueprint $table) {
            $table->id('event_id');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->enum('mode', ['online', 'offline']);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('location')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('meeting_url')->nullable();
            $table->string('poster_path')->nullable();
            $table->enum('status', ['draft', 'published', 'cancelled'])->default('draft');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        Schema::dropIfExists('events');
    }
};
