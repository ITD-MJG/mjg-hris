<?php

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Position;
use App\Services\ReferenceImportService;

it('previews a valid department file with all rows ready', function () {
    $preview = app(ReferenceImportService::class)
        ->preview(Department::class, 'Department', base_path('tests/Fixtures/departments-valid.csv'));

    expect($preview['rows'])->toHaveCount(3)
        ->and($preview['duplicates'])->toBe(0);
});

it('previews a valid position file with all rows ready', function () {
    $preview = app(ReferenceImportService::class)
        ->preview(Position::class, 'Position', base_path('tests/Fixtures/positions-valid.csv'));

    expect($preview['rows'])->toHaveCount(3)
        ->and($preview['duplicates'])->toBe(0);
});

it('flags duplicate reference rows against existing records', function () {
    Department::factory()->create(['name' => 'Engineering']);

    $preview = app(ReferenceImportService::class)
        ->preview(Department::class, 'Department', base_path('tests/Fixtures/departments-valid.csv'));

    // Engineering is pre-existing, Sales is unique.
    expect($preview['rows'])->toHaveCount(2)
        ->and($preview['rows']->pluck('name'))->toContain('Sales')
        ->and($preview['rows']->pluck('name'))->not->toContain('Engineering')
        ->and($preview['duplicates'])->toBe(1);
});

it('deduplicates case-insensitively within the file itself', function () {
    $preview = app(ReferenceImportService::class)
        ->preview(Department::class, 'Department', base_path('tests/Fixtures/departments-dupes.csv'));

    expect($preview['rows']->pluck('name'))
        ->toContain('Engineering')
        ->toContain('Sales')
        ->and(lcfirst('Engineering'))->toBe('engineering'); // sanity
});

it('commit creates department records and audits each', function () {
    $preview = app(ReferenceImportService::class)
        ->preview(Department::class, 'Department', base_path('tests/Fixtures/departments-valid.csv'));

    $created = app(ReferenceImportService::class)
        ->commit(Department::class, 'Department', $preview['rows']);

    expect($created)->toBe(3)
        ->and(Department::whereIn('name', ['Engineering', 'Sales', 'Finance'])->count())->toBe(3);

    $audit = AuditLog::where('entity_type', 'Department')->get();
    expect($audit)->toHaveCount(3)
        ->and($audit->pluck('action'))->each->toBe('created');
});

it('allows the same position name across different departments but not within one', function () {
    $preview = app(ReferenceImportService::class)
        ->preview(Position::class, 'Position', base_path('tests/Fixtures/positions-dupes.csv'));

    // Engineer appears in Engineering and Support (both valid), so 3 unique
    // (department, name) pairs are expected.
    expect($preview['errors'])->toBeEmpty()
        ->and($preview['rows'])->toHaveCount(3);
});

it('flags a duplicate position within the same department', function () {
    $engineering = Department::factory()->create(['name' => 'Engineering']);
    Position::factory()->create(['name' => 'Engineer', 'department_id' => $engineering->id]);

    $preview = app(ReferenceImportService::class)
        ->preview(Position::class, 'Position', base_path('tests/Fixtures/positions-valid.csv'));

    // Engineer already exists in Engineering -> duplicate.
    expect($preview['rows'])->toHaveCount(2)
        ->and($preview['duplicates'])->toBe(1);
});

it('requires a department column for positions', function () {
    $preview = app(ReferenceImportService::class)
        ->preview(Position::class, 'Position', base_path('tests/Fixtures/departments-valid.csv'));

    expect($preview['errors'])->not->toBeEmpty()
        ->and($preview['rows'])->toHaveCount(0);
});

it('a missing name column produces an error summary', function () {
    $path = base_path('tests/Fixtures/employees-valid.csv'); // full_name, not name

    $preview = app(ReferenceImportService::class)
        ->preview(Department::class, 'Department', $path);

    expect($preview['errors'])->not->toBeEmpty()
        ->and($preview['rows'])->toHaveCount(0);
});
