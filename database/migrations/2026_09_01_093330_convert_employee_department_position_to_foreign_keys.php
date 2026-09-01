<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convert employees.department / employees.position (string columns) into
     * foreign keys referencing the new departments / positions tables.
     *
     * Existing string values are mapped to (or created as) rows in the new
     * tables, then the string columns are dropped.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->after('position');
            $table->unsignedBigInteger('position_id')->nullable()->after('department_id');
        });

        // Map existing string values to new rows (case-insensitive match).
        $this->mapColumnToTable('department', 'departments');
        $this->mapColumnToTable('position', 'positions');

        Schema::table('employees', function (Blueprint $table) {
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('position_id')->references('id')->on('positions')->nullOnDelete();
            $table->dropColumn(['department', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('department')->nullable()->after('position_id');
            $table->string('position')->nullable()->after('department');
        });

        // Restore string values from the mapped rows.
        DB::table('employees')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->update(['employees.department' => DB::raw('departments.name')]);

        DB::table('employees')
            ->leftJoin('positions', 'employees.position_id', '=', 'positions.id')
            ->update(['employees.position' => DB::raw('positions.name')]);

        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['position_id']);
            $table->dropColumn(['department_id', 'position_id']);
        });
    }

    /**
     * Create rows in the target table for every distinct non-null value of
     * the given employee column, then set the matching FK on each employee.
     */
    protected function mapColumnToTable(string $column, string $table): void
    {
        $values = DB::table('employees')
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->pluck($column);

        foreach ($values as $value) {
            $id = DB::table($table)
                ->whereRaw('lower(name) = ?', [mb_strtolower($value)])
                ->value('id');

            if (! $id) {
                $id = DB::table($table)->insertGetId(['name' => $value, 'created_at' => now(), 'updated_at' => now()]);
            }

            DB::table('employees')
                ->where($column, $value)
                ->update(["{$column}_id" => $id]);
        }
    }
};
