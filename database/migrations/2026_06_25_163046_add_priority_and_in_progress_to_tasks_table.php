<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add priority column
        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium')->after('status');
        });

        // 2. Alter status enum to include 'In Progress'
        // SQLite doesn't support ALTER COLUMN, so we use a workaround
        // For SQLite: recreate logic is handled via DB-specific raw SQL
        // For MySQL: we can modify the column directly
        $connection = config('database.default');

        if ($connection === 'sqlite') {
            // SQLite: recreate the table with new enum values
            // Since SQLite doesn't enforce enums natively (stored as text), just update the model validation
            // The enum is only enforced at the application layer, so nothing needed for SQLite
        } else {
            // MySQL: alter the enum
            \DB::statement("ALTER TABLE tasks MODIFY COLUMN status ENUM('Todo', 'In Progress', 'Done') NOT NULL DEFAULT 'Todo'");
        }
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('priority');
        });

        $connection = config('database.default');
        if ($connection !== 'sqlite') {
            \DB::statement("ALTER TABLE tasks MODIFY COLUMN status ENUM('Todo', 'Done') NOT NULL DEFAULT 'Todo'");
        }
    }
};
