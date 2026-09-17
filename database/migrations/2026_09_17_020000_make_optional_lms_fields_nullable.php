<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * توحيد الـ Validation مع الداتابيز:
 * - StoreAssignmentRequest: description + due_date = nullable
 * - StoreCourseRequest: scheduled_at = nullable
 * لكن الأعمدة كانت NOT NULL بدون default → أي إنشاء بدونها كان يضرب QueryException.
 */
return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `assignments` MODIFY `description` TEXT NULL');
            DB::statement('ALTER TABLE `assignments` MODIFY `due_date` DATETIME NULL');
            DB::statement('ALTER TABLE `courses` MODIFY `scheduled_at` DATETIME NULL');
            return;
        }

        if ($driver === 'sqlite') {
            // SQLite لا يدعم MODIFY — إعادة بناء عبر نسخ البيانات
            $this->rebuildSqliteTable('assignments', ['description', 'due_date']);
            $this->rebuildSqliteTable('courses', ['scheduled_at']);
            return;
        }

        // PostgreSQL
        DB::statement('ALTER TABLE assignments ALTER COLUMN description DROP NOT NULL');
        DB::statement('ALTER TABLE assignments ALTER COLUMN due_date DROP NOT NULL');
        DB::statement('ALTER TABLE courses ALTER COLUMN scheduled_at DROP NOT NULL');
    }

    public function down(): void
    {
        // لا نرجع NOT NULL حتى لا نكسر بيانات موجودة بقيم فارغة
    }

    protected function rebuildSqliteTable(string $table, array $columns): void
    {
        $info = DB::select("PRAGMA table_info({$table})");
        $defs = [];
        foreach ($info as $col) {
            $def = "\"{$col->name}\" {$col->type}";
            if (! in_array($col->name, $columns, true) && $col->notnull) {
                $def .= ' NOT NULL';
            }
            if ($col->dflt_value !== null) {
                $def .= " DEFAULT {$col->dflt_value}";
            }
            if ($col->pk) {
                $def .= ' PRIMARY KEY';
            }
            $defs[] = $def;
        }
        $cols = implode(', ', array_map(fn ($c) => "\"{$c->name}\"", $info));
        DB::statement("ALTER TABLE {$table} RENAME TO {$table}_backup_nullable_fix");
        DB::statement('CREATE TABLE ' . $table . ' (' . implode(', ', $defs) . ')');
        DB::statement("INSERT INTO {$table} ({$cols}) SELECT {$cols} FROM {$table}_backup_nullable_fix");
        DB::statement("DROP TABLE {$table}_backup_nullable_fix");
    }
};
