<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A generated PKWT exists before the candidate becomes an employee, so the
     * owning employee_id must be nullable. This is what lets a draft contract
     * be stored as a real Document — and therefore inherit versioning, the
     * policy-gated download route, and audit logging — while still unassigned.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable(false)->change();
        });
    }
};
