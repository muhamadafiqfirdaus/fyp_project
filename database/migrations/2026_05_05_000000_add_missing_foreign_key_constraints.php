<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->deleteOrphanedRows();
        $this->normalizeUserReferenceColumns();
        $this->normalizeEventRegistrationReferenceColumns();

        $this->addForeignKey('postings', 'postings_user_id_foreign', 'user_id', 'users', 'id');
        $this->addForeignKey('student_profiles', 'student_profiles_user_id_foreign', 'user_id', 'users', 'id');
        $this->addForeignKey('alumni_profiles', 'alumni_profiles_user_id_foreign', 'user_id', 'users', 'id');
        $this->addForeignKey('employer_profiles', 'employer_profiles_user_id_foreign', 'user_id', 'users', 'id');
        $this->addForeignKey('points_logs', 'points_logs_user_id_foreign', 'user_id', 'users', 'id');
        $this->addForeignKey('event_registrations', 'event_registrations_event_id_foreign', 'event_id', 'events', 'event_id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->dropForeignKey('event_registrations', 'event_registrations_event_id_foreign');
        $this->dropForeignKey('points_logs', 'points_logs_user_id_foreign');
        $this->dropForeignKey('employer_profiles', 'employer_profiles_user_id_foreign');
        $this->dropForeignKey('alumni_profiles', 'alumni_profiles_user_id_foreign');
        $this->dropForeignKey('student_profiles', 'student_profiles_user_id_foreign');
        $this->dropForeignKey('postings', 'postings_user_id_foreign');
    }

    private function deleteOrphanedRows(): void
    {
        foreach (['postings', 'student_profiles', 'alumni_profiles', 'employer_profiles', 'points_logs'] as $table) {
            DB::statement("DELETE `{$table}` FROM `{$table}` LEFT JOIN `users` ON `{$table}`.`user_id` = `users`.`id` WHERE `users`.`id` IS NULL");
        }

        DB::statement('DELETE `event_registrations` FROM `event_registrations` LEFT JOIN `events` ON `event_registrations`.`event_id` = `events`.`event_id` WHERE `events`.`event_id` IS NULL');
    }

    private function normalizeUserReferenceColumns(): void
    {
        foreach (['postings', 'student_profiles', 'alumni_profiles', 'employer_profiles', 'points_logs'] as $table) {
            if ($this->columnType($table, 'user_id') === $this->columnType('users', 'id')) {
                continue;
            }

            DB::statement("ALTER TABLE `{$table}` MODIFY `user_id` {$this->userIdColumnSqlType()} NOT NULL");
        }
    }

    private function normalizeEventRegistrationReferenceColumns(): void
    {
        if (
            $this->columnType('event_registrations', 'event_id')
            !== $this->columnType('events', 'event_id')
        ) {
            DB::statement(
                "ALTER TABLE `event_registrations` MODIFY `event_id` {$this->columnSqlType('events', 'event_id')} NOT NULL"
            );
        }

        if (
            $this->columnType('event_registrations', 'user_id')
            !== $this->columnType('users', 'id')
        ) {
            DB::statement(
                "ALTER TABLE `event_registrations` MODIFY `user_id` {$this->userIdColumnSqlType()} NOT NULL"
            );
        }
    }

    private function userIdColumnSqlType(): string
    {
        return $this->columnSqlType('users', 'id');
    }

    private function columnSqlType(string $table, string $column): string
    {
        return strtoupper($this->columnType($table, $column));
    }

    private function columnType(string $table, string $column): string
    {
        $columnInfo = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = ?", [$column]);

        return strtolower((string) $columnInfo->Type);
    }

    private function addForeignKey(
        string $table,
        string $constraint,
        string $column,
        string $referencedTable,
        string $referencedColumn,
    ): void {
        if ($this->foreignKeyExists($table, $constraint)) {
            return;
        }

        DB::statement(
            "ALTER TABLE `{$table}` ADD CONSTRAINT `{$constraint}` FOREIGN KEY (`{$column}`) REFERENCES `{$referencedTable}` (`{$referencedColumn}`) ON DELETE CASCADE"
        );
    }

    private function dropForeignKey(string $table, string $constraint): void
    {
        if (! $this->foreignKeyExists($table, $constraint)) {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->whereRaw('CONSTRAINT_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $constraint)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }
};
