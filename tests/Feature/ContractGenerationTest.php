<?php

use App\Models\ContractDraft;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Position;
use App\Services\ContractGenerator;
use App\Services\ContractOnboardingService;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DocxText;

beforeEach(function () {
    Storage::fake('documents');
});

it('stores a generated PKWT on the private documents disk', function () {
    $draft = ContractDraft::factory()->sixDayWeek()->create();

    $version = app(ContractGenerator::class)->generate($draft);

    expect($version->storage_path)->toStartWith('contracts/')
        ->and($version->original_name)->toEndWith('.docx')
        ->and(Storage::disk('documents')->exists($version->storage_path))->toBeTrue();
});

it('creates an unassigned contract document for the draft', function () {
    $draft = ContractDraft::factory()->create();

    app(ContractGenerator::class)->generate($draft);

    $document = $draft->fresh()->document;

    expect($document)->not->toBeNull()
        ->and($document->type)->toBe('contract')
        ->and($document->employee_id)->toBeNull();
});

it('marks the draft as generated and links the document', function () {
    $draft = ContractDraft::factory()->create();

    app(ContractGenerator::class)->generate($draft);

    expect($draft->fresh()->status)->toBe(ContractDraft::STATUS_GENERATED)
        ->and($draft->fresh()->document_id)->not->toBeNull();
});

it('writes the rendered contract content into the stored file', function () {
    $draft = ContractDraft::factory()->sixDayWeek()->create([
        'full_name' => 'Budi Santoso',
        'ktp_number' => '3201041104030009',
        'position_name' => 'Staff Gudang',
    ]);

    $version = app(ContractGenerator::class)->generate($draft);

    $text = DocxText::fromFile(Storage::disk('documents')->path($version->storage_path));

    expect($text)->toContain('Nama: Budi Santoso')
        ->and($text)->toContain('NIK: 3201041104030009')
        ->and($text)->toContain('Jabatan: Staff Gudang');
});

it('regenerating adds a new version instead of replacing the issued one', function () {
    $draft = ContractDraft::factory()->create();

    $first = app(ContractGenerator::class)->generate($draft);
    $second = app(ContractGenerator::class)->generate($draft->fresh());

    expect($draft->fresh()->document->versions)->toHaveCount(2)
        ->and($second->id)->not->toBe($first->id)
        ->and($draft->fresh()->document->current_version_id)->toBe($second->id);
});

it('refuses to generate an incomplete draft', function () {
    $draft = ContractDraft::factory()->make(['ktp_number' => null]);

    expect($draft->isReadyToGenerate())->toBeFalse();

    app(ContractGenerator::class)->generate($draft);
})->throws(RuntimeException::class);

it('does not create a document when generation fails', function () {
    $draft = ContractDraft::factory()->make(['full_name' => null]);

    try {
        app(ContractGenerator::class)->generate($draft);
    } catch (RuntimeException) {
        // expected
    }

    expect(Document::query()->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Onboarding
|--------------------------------------------------------------------------
*/

it('creates an employee from the contract on onboarding', function () {
    $draft = ContractDraft::factory()->sixDayWeek()->create([
        'full_name' => 'Siti Aminah',
        'position_name' => 'Perawat Klinik',
        'department_name' => 'Marketing Public Health',
        'start_date' => '2026-09-14',
    ]);

    app(ContractGenerator::class)->generate($draft);

    $employee = app(ContractOnboardingService::class)->onboard($draft->fresh());

    expect($employee->full_name)->toBe('Siti Aminah')
        ->and($employee->employment_status)->toBe(Employee::STATUS_ACTIVE)
        ->and($employee->department->name)->toBe('Marketing Public Health')
        ->and($employee->position->name)->toBe('Perawat Klinik')
        ->and($employee->hire_date->toDateString())->toBe('2026-09-14');
});

it('reuses an existing department and position rather than duplicating them', function () {
    $existing = ContractDraft::factory()->create([
        'department_name' => 'Finance',
        'position_name' => 'Accountant',
    ]);

    app(ContractGenerator::class)->generate($existing);
    app(ContractOnboardingService::class)->onboard($existing->fresh());

    $second = ContractDraft::factory()->create([
        'department_name' => 'Finance',
        'position_name' => 'Accountant',
    ]);

    app(ContractGenerator::class)->generate($second);
    app(ContractOnboardingService::class)->onboard($second->fresh());

    expect(Department::where('name', 'Finance')->count())->toBe(1)
        ->and(Position::where('name', 'Accountant')->count())->toBe(1);
});

it('attaches the generated contract to the new employee', function () {
    $draft = ContractDraft::factory()->create();
    app(ContractGenerator::class)->generate($draft);

    $employee = app(ContractOnboardingService::class)->onboard($draft->fresh());

    expect($draft->fresh()->document->employee_id)->toBe($employee->id)
        ->and($employee->documents)->toHaveCount(1);
});

it('marks the draft onboarded and records the employee', function () {
    $draft = ContractDraft::factory()->create();
    app(ContractGenerator::class)->generate($draft);

    $employee = app(ContractOnboardingService::class)->onboard($draft->fresh());

    expect($draft->fresh()->status)->toBe(ContractDraft::STATUS_ONBOARDED)
        ->and($draft->fresh()->employee_id)->toBe($employee->id);
});

it('refuses to onboard a draft whose contract has not been generated', function () {
    $draft = ContractDraft::factory()->create();

    app(ContractOnboardingService::class)->onboard($draft);
})->throws(RuntimeException::class);

it('refuses to onboard the same draft twice', function () {
    $draft = ContractDraft::factory()->create();
    app(ContractGenerator::class)->generate($draft);

    app(ContractOnboardingService::class)->onboard($draft->fresh());
    app(ContractOnboardingService::class)->onboard($draft->fresh());
})->throws(RuntimeException::class);
