<?php

// C:\Users\acer\Herd\fyp_project\database\migrations\2026_04_05_143900_add_role_and_status_to_users_table.php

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
            if (! Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['student', 'alumni', 'employer', 'admin'])
                    ->default('student')
                    ->after('password');
            }

            if (! Schema::hasColumn('users', 'status')) {
                $table->enum('status', ['pending', 'active', 'suspended'])
                    ->default('pending')
                    ->after('role');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'status')) {
                $table->dropColumn('status');
            }

            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }
        });
    }
};
