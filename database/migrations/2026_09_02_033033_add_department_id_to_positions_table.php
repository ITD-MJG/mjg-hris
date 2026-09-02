<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Scope positions to a department. Each department may define its own
     * position names, so uniqueness is enforced per (department_id, name)
     * rather than globally.
     *
     * Existing global positions are backfilled into a default "Unassigned"
     * department so no data is lost; admins can reassign them afterwards.
     */
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->after('id');
        });

        // Backfill existing positions into a default department.
        $defaultId = DB::table('departments')->where('name', 'Unassigned')->value('id')
            ?? DB::table('departments')->insertGetId([
                'name' => 'Unassigned',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('positions')->whereNull('department_id')->update(['department_id' => $defaultId]);

        Schema::table('positions', function (Blueprint $table) {
            $table->foreign('department_id')->references('id')->on('departments')->cascadeOnDelete();
            $table->dropUnique('positions_name_unique');
        });

        // SQLite recreates the table on ->change(), so the composite unique
        // index must be created in a separate statement afterwards.
        Schema::table('positions', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable(false)->change();
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->unique(['department_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropUnique(['department_id', 'name']);
            $table->unique('name');
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });
    }
};
