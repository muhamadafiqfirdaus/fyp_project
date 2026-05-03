<?php

use App\Enums\PostingStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('postings', function (Blueprint $table): void {
            if (! Schema::hasColumn('postings', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('rejection_reason')->index();
            }

            if (! Schema::hasColumn('postings', 'renewed_at')) {
                $table->timestamp('renewed_at')->nullable()->after('expires_at');
            }
        });

        DB::table('postings')
            ->where('status', PostingStatus::Approved->value)
            ->whereNull('expires_at')
            ->orderBy('id')
            ->chunkById(100, function ($postings): void {
                foreach ($postings as $posting) {
                    DB::table('postings')
                        ->where('id', $posting->id)
                        ->update([
                            'expires_at' => Carbon::parse($posting->created_at)->addMonths(3),
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('postings', function (Blueprint $table): void {
            if (Schema::hasColumn('postings', 'renewed_at')) {
                $table->dropColumn('renewed_at');
            }

            if (Schema::hasColumn('postings', 'expires_at')) {
                $table->dropIndex(['expires_at']);
                $table->dropColumn('expires_at');
            }
        });
    }
};
