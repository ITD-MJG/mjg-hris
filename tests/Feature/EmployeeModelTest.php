<?php

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\QueryException;

it('creates a valid employee via factory', function () {
    $employee = Employee::factory()->create();

    expect($employee->full_name)->not->toBeNull()
        ->and($employee->employment_status)->toBe(Employee::STATUS_ACTIVE);
});

it('resolves employee to documents relationship', function () {
    $employee = Employee::factory()->create();
    Document::factory()->count(2)->create(['employee_id' => $employee->id]);

    expect($employee->documents)->toHaveCount(2);
});

it('resolves document to versions relationship', function () {
    $document = Document::factory()->create();
    DocumentVersion::factory()->count(3)->create(['document_id' => $document->id]);

    expect($document->versions)->toHaveCount(3);
});

it('supports the head pointer to the current version', function () {
    $document = Document::factory()->withVersion()->create();

    expect($document->currentVersion)->not->toBeNull()
        ->and($document->current_version_id)->toBe($document->currentVersion->id);
});

it('resolves the manager reporting line', function () {
    $manager = Employee::factory()->create();
    $report = Employee::factory()->create(['manager_id' => $manager->id]);

    expect($report->manager->id)->toBe($manager->id)
        ->and($manager->reports->pluck('id'))->toContain($report->id);
});

it('creates an audit log entry', function () {
    $user = User::factory()->create();
    $log = AuditLog::factory()->create(['user_id' => $user->id, 'entity_type' => 'employee']);

    expect($log->user->id)->toBe($user->id)
        ->and($log->action)->toBe('updated')
        ->and($log->after)->toBeArray();
});

it('terminated employees are excluded from the active scope', function () {
    $active = Employee::factory()->create();
    $terminated = Employee::factory()->terminated()->create();

    $ids = Employee::active()->pluck('id');

    expect($ids)->toContain($active->id)
        ->and($ids)->not->toContain($terminated->id);
});

it('deactivating a user sets is_active false and excludes from active scope', function () {
    $user = User::factory()->create(['is_active' => false]);

    expect($user->is_active)->toBeFalse()
        ->and(User::active()->pluck('id'))->not->toContain($user->id);
});

it('enforces valid employment status values', function () {
    expect(fn () => Employee::factory()->create(['employment_status' => 'bogus']))
        ->toThrow(QueryException::class);
});

it('employee self-service subset is defined', function () {
    expect(Employee::EMPLOYEE_EDITABLE_FIELDS)->toBe(['email', 'phone', 'emergency_contact', 'photo_path']);
});

it('deleting a document cascades its versions', function () {
    $document = Document::factory()->withVersion()->create();
    $versionId = $document->current_version_id;

    $document->delete();

    expect(DocumentVersion::find($versionId))->toBeNull();
});
