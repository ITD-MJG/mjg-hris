<?php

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
        Schema::create('contract_drafts', function (Blueprint $table) {
            $table->id();

            // Contract number, e.g. "017/PKWT/MJG/IX/2026". Unique so the same
            // number can never be issued twice.
            $table->string('nomor')->unique();

            // The candidate. A PKWT is drafted before the person is an
            // employee, so this is their own record — not the employees table.
            // These are nullable because a draft is filled in incrementally;
            // ContractDraft::isReadyToGenerate() is the gate that decides when
            // there is enough to render a contract.
            $table->string('full_name')->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender')->nullable();
            $table->text('address')->nullable();
            $table->string('ktp_number')->nullable();

            // Free text: the Position/Department rows may not exist yet.
            $table->string('position_name')->nullable();
            $table->string('department_name')->nullable();

            // Terms.
            $table->string('work_pattern')->nullable();
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            // Lifecycle: draft -> generated -> onboarded.
            $table->string('status')->default('draft');

            // Template revision this draft was rendered from, so a stored
            // contract can always be traced back to the wording that produced
            // it. Null until the template gains explicit versioning.
            $table->string('template_version')->nullable();

            // Set when the PKWT file is generated; the generated document is a
            // first-class Document so it reuses versioning and access control.
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();

            // Set when the candidate is promoted to an employee.
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contract_drafts');
    }
};
