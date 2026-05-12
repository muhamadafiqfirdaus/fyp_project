<?php

use App\Enums\PostingTrackingStatus;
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
        if (Schema::hasTable('posting_trackings')) {
            $this->completeExistingTable();

            return;
        }

        Schema::create('posting_trackings', function (Blueprint $table): void {
            $table->id();
            $this->addReferenceColumn($table, 'users', 'user_id');
            $this->addReferenceColumn($table, 'postings', 'posting_id');
            $table->string('status', 32)->default(PostingTrackingStatus::Saved->value);
            $table->timestamps();

            $table->unique(['user_id', 'posting_id']);
            $table->index(['user_id', 'status']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('posting_id')->references('id')->on('postings')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posting_trackings');
    }

    private function addReferenceColumn(Blueprint $table, string $referencedTable, string $column): void
    {
        $idType = $this->idColumnType($referencedTable);

        if (str_contains($idType, 'bigint')) {
            str_contains($idType, 'unsigned')
                ? $table->unsignedBigInteger($column)
                : $table->bigInteger($column);

            return;
        }

        str_contains($idType, 'unsigned')
            ? $table->unsignedInteger($column)
            : $table->integer($column);
    }

    private function completeExistingTable(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->normalizeReferenceColumn('user_id', 'users');
        $this->normalizeReferenceColumn('posting_id', 'postings');
        $this->addUniqueIndexIfMissing(
            'posting_trackings_user_id_posting_id_unique',
            'user_id',
            'posting_id',
        );
        $this->addIndexIfMissing(
            'posting_trackings_user_id_status_index',
            'user_id',
            'status',
        );
        $this->addForeignKeyIfMissing(
            'posting_trackings_user_id_foreign',
            'user_id',
            'users',
            'id',
        );
        $this->addForeignKeyIfMissing(
            'posting_trackings_posting_id_foreign',
            'posting_id',
            'postings',
            'id',
        );
    }

    private function normalizeReferenceColumn(string $column, string $referencedTable): void
    {
        $columnType = strtoupper($this->idColumnType($referencedTable));

        DB::statement("ALTER TABLE `posting_trackings` MODIFY `{$column}` {$columnType} NOT NULL");
    }

    private function addUniqueIndexIfMissing(string $index, string ...$columns): void
    {
        if ($this->indexExists($index)) {
            return;
        }

        $columnList = collect($columns)
            ->map(fn (string $column): string => "`{$column}`")
            ->implode(', ');

        DB::statement("ALTER TABLE `posting_trackings` ADD UNIQUE `{$index}` ({$columnList})");
    }

    private function addIndexIfMissing(string $index, string ...$columns): void
    {
        if ($this->indexExists($index)) {
            return;
        }

        $columnList = collect($columns)
            ->map(fn (string $column): string => "`{$column}`")
            ->implode(', ');

        DB::statement("ALTER TABLE `posting_trackings` ADD INDEX `{$index}` ({$columnList})");
    }

    private function addForeignKeyIfMissing(
        string $constraint,
        string $column,
        string $referencedTable,
        string $referencedColumn,
    ): void {
        if ($this->foreignKeyExists($constraint)) {
            return;
        }

        DB::statement(
            "ALTER TABLE `posting_trackings` ADD CONSTRAINT `{$constraint}` FOREIGN KEY (`{$column}`) REFERENCES `{$referencedTable}` (`{$referencedColumn}`) ON DELETE CASCADE"
        );
    }

    private function idColumnType(string $table): string
    {
        if (DB::getDriverName() === 'mysql') {
            $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'id'");

            return strtolower((string) $column->Type);
        }

        return Schema::getColumnType($table, 'id');
    }

    private function indexExists(string $index): bool
    {
        return DB::table('information_schema.STATISTICS')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', 'posting_trackings')
            ->where('INDEX_NAME', $index)
            ->exists();
    }

    private function foreignKeyExists(string $constraint): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->whereRaw('CONSTRAINT_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', 'posting_trackings')
            ->where('CONSTRAINT_NAME', $constraint)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }
};
