<?php

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Employee;
use App\Models\User;
use App\Services\DocumentVersionService;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    Storage::fake('documents');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function u5RoleUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

it('creating a document with a file promotes a current version', function () {
    $admin = u5RoleUser('admin');
    $employee = Employee::factory()->create();

    $this->actingAs($admin);

    // Simulate the service directly (the resource's afterSave calls it).
    $document = Document::create([
        'employee_id' => $employee->id,
        'title' => 'Employment Contract',
        'type' => 'contract',
        'tags' => ['contract', 'onboarding'],
    ]);

    $version = app(DocumentVersionService::class)
        ->promote($document, 'uploads/contract.pdf', 'contract.pdf');

    expect($document->fresh()->current_version_id)->toBe($version->id)
        ->and($document->versions)->toHaveCount(1);
});

it('uploading a second file creates a new version and keeps the prior one', function () {
    $admin = u5RoleUser('admin');
    $employee = Employee::factory()->create();

    $this->actingAs($admin);

    $service = app(DocumentVersionService::class);
    $document = Document::factory()->create(['employee_id' => $employee->id]);

    $v1 = $service->promote($document, 'uploads/v1.pdf', 'v1.pdf');
    $v2 = $service->promote($document, 'uploads/v2.pdf', 'v2.pdf');

    expect($document->versions)->toHaveCount(2)
        ->and($document->fresh()->current_version_id)->toBe($v2->id)
        ->and(DocumentVersion::find($v1->id))->not->toBeNull();
});

it('upload without a file creates no version', function () {
    $employee = Employee::factory()->create();
    $document = Document::factory()->create(['employee_id' => $employee->id]);

    app(DocumentVersionService::class)->promote($document, null);

    expect($document->versions)->toHaveCount(0);
});

it('an admin can download a document version', function () {
    $admin = u5RoleUser('admin');
    $employee = Employee::factory()->create();

    Storage::disk('documents')->put('uploads/contract.pdf', 'pdf-bytes');
    $document = Document::factory()->create(['employee_id' => $employee->id]);
    $version = DocumentVersion::create([
        'document_id' => $document->id,
        'storage_path' => 'uploads/contract.pdf',
        'original_name' => 'contract.pdf',
    ]);
    $document->update(['current_version_id' => $version->id]);

    $this->actingAs($admin)
        ->get(route('documents.download', $version))
        ->assertOk()
        ->assertDownload('contract.pdf');
});

it('an employee cannot download another employee document', function () {
    $ownerEmployee = Employee::factory()->create();
    $ownerUser = u5RoleUser('employee');
    $ownerEmployee->update(['user_id' => $ownerUser->id]);

    Storage::disk('documents')->put('uploads/private.pdf', 'secret');
    $document = Document::factory()->create(['employee_id' => $ownerEmployee->id]);
    $version = DocumentVersion::create([
        'document_id' => $document->id,
        'storage_path' => 'uploads/private.pdf',
        'original_name' => 'private.pdf',
    ]);

    // Owner can download their own.
    $this->actingAs($ownerUser)->get(route('documents.download', $version))->assertOk();

    // A different employee cannot.
    $otherEmployee = Employee::factory()->create();
    $otherUser = u5RoleUser('employee');
    $otherEmployee->update(['user_id' => $otherUser->id]);
    $this->actingAs($otherUser)->get(route('documents.download', $version))->assertForbidden();
});

it('unauthenticated download is redirected to login', function () {
    $employee = Employee::factory()->create();
    $version = DocumentVersion::factory()->create(['document_id' => Document::factory()->create(['employee_id' => $employee->id])->id]);

    $this->get(route('documents.download', $version))->assertRedirect();
});

it('a terminated employee with a live session cannot download documents', function () {
    $employeeUser = u5RoleUser('employee');
    $employee = Employee::factory()->create(['user_id' => $employeeUser->id]);

    Storage::disk('documents')->put('uploads/private.pdf', 'secret');
    $document = Document::factory()->create(['employee_id' => $employee->id]);
    $version = DocumentVersion::create([
        'document_id' => $document->id,
        'storage_path' => 'uploads/private.pdf',
        'original_name' => 'private.pdf',
    ]);

    // Sanity: an active owner can download.
    $this->actingAs($employeeUser)->get(route('documents.download', $version))->assertOk();

    // Terminating deactivates the account; even with a still-valid session
    // the download route must reject them (R23).
    $employee->update(['employment_status' => Employee::STATUS_TERMINATED]);
    $employeeUser->refresh();
    expect($employeeUser->is_active)->toBeFalse();
    $this->actingAs($employeeUser)->get(route('documents.download', $version))->assertForbidden();
});

it('deleting an employee deactivates their linked login account', function () {
    $employeeUser = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $employeeUser->id]);

    $employee->delete();

    expect($employeeUser->fresh()->is_active)->toBeFalse();
});

it('admin document list page renders', function () {
    $admin = u5RoleUser('admin');
    Employee::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get('/admin/documents')
        ->assertOk();
});

it('the employee panel cannot see document management', function () {
    $user = u5RoleUser('employee');
    Employee::factory()->create(['user_id' => $user->id]);

    // Employee has no admin access.
    $this->actingAs($user)->get('/admin/documents')->assertForbidden();
});
