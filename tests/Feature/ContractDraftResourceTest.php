<?php

use App\Filament\Admin\Resources\ContractDrafts\Pages\CreateContractDraft;
use App\Filament\Admin\Resources\ContractDrafts\Pages\EditContractDraft;
use App\Filament\Admin\Resources\ContractDrafts\Pages\ListContractDrafts;
use App\Models\ContractDraft;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    Storage::fake('documents');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function contractRoleUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

/**
 * A complete set of form data for a candidate who is not yet an employee.
 *
 * @return array<string, mixed>
 */
function contractFormData(array $overrides = []): array
{
    Department::firstOrCreate(['name' => 'Marketing Public Health']);

    return array_merge([
        'nomor' => '021/PKWT/MJG/IX/2026',
        'work_pattern' => ContractDraft::WORK_PATTERN_6_DAY,
        'full_name' => 'Dewi Lestari',
        'birth_place' => 'Bandung',
        'birth_date' => '1995-03-02',
        'gender' => 'Perempuan',
        'ktp_number' => '3273010203950001',
        'address' => 'Jl. Merdeka No. 1, Bandung',
        'position_name' => 'Sales Executive',
        'department_name' => 'Marketing Public Health',
        'duration_months' => 6,
        'start_date' => '2026-09-14',
        'end_date' => '2027-03-13',
    ], $overrides);
}

it('lists contract drafts', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    $drafts = ContractDraft::factory()->count(3)->create();

    Livewire::test(ListContractDrafts::class)
        ->assertCanSeeTableRecords($drafts);
});

it('creates a contract draft for a candidate who is not an employee', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    Livewire::test(CreateContractDraft::class)
        ->fillForm(contractFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(ContractDraft::class, [
        'nomor' => '021/PKWT/MJG/IX/2026',
        'full_name' => 'Dewi Lestari',
        'status' => ContractDraft::STATUS_DRAFT,
        'employee_id' => null,
    ]);
});

it('offers the departments from the directory in a select', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    Department::factory()->create(['name' => 'Finance']);
    Department::factory()->create(['name' => 'Quality Assurance']);

    Livewire::test(CreateContractDraft::class)
        ->assertFormFieldExists('department_name', function ($formField) {
            return $formField instanceof Select
                && array_keys($formField->getOptions()) === ['Finance', 'Quality Assurance', 'Unassigned'];
        });
});

it('rejects a department that is not in the directory', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    Livewire::test(CreateContractDraft::class)
        ->fillForm(contractFormData(['department_name' => 'Nonexistent Department']))
        ->call('create')
        ->assertHasFormErrors(['department_name' => 'in']);
});

it('rejects a duplicate contract number', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    ContractDraft::factory()->create(['nomor' => '017/PKWT/MJG/IX/2026']);

    Livewire::test(CreateContractDraft::class)
        ->fillForm(contractFormData(['nomor' => '017/PKWT/MJG/IX/2026']))
        ->call('create')
        ->assertHasFormErrors(['nomor' => 'unique']);
});

it('uses native inputs for the date and gender fields', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    $component = Livewire::test(CreateContractDraft::class);

    foreach (['birth_date', 'start_date', 'end_date'] as $field) {
        $component->assertFormFieldExists($field, function ($formField) {
            return $formField instanceof DatePicker
                && $formField->isNative();
        });
    }

    $component->assertFormFieldExists('gender', function ($formField) {
        return $formField instanceof Select
            && $formField->isNative();
    });
});

it('derives the end date from the start date and duration', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    Livewire::test(CreateContractDraft::class)
        ->fillForm([
            'duration_months' => 6,
            'start_date' => '2026-09-14',
        ])
        ->assertFormSet([
            // 14 Sep 2026 + 6 months - 1 day, matching both reference contracts.
            'end_date' => '2027-03-13',
        ]);
});

it('generates a PKWT from the edit page', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    $draft = ContractDraft::factory()->create();

    Livewire::test(EditContractDraft::class, ['record' => $draft->id])
        ->callAction('generate');

    expect($draft->fresh()->status)->toBe(ContractDraft::STATUS_GENERATED)
        ->and($draft->fresh()->document)->not->toBeNull();
});

it('onboards a candidate from the edit page', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    $draft = ContractDraft::factory()->create();

    Livewire::test(EditContractDraft::class, ['record' => $draft->id])
        ->callAction('generate');

    Livewire::test(EditContractDraft::class, ['record' => $draft->id])
        ->callAction('onboard');

    expect($draft->fresh()->status)->toBe(ContractDraft::STATUS_ONBOARDED)
        ->and($draft->fresh()->employee_id)->not->toBeNull();
});

it('creates the department and position when they do not exist yet', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    $draft = ContractDraft::factory()->create([
        'department_name' => 'Quality Assurance',
        'position_name' => 'QC Analyst',
    ]);

    Livewire::test(EditContractDraft::class, ['record' => $draft->id])
        ->callAction('generate');
    Livewire::test(EditContractDraft::class, ['record' => $draft->id])
        ->callAction('onboard');

    expect(Department::where('name', 'Quality Assurance')->exists())->toBeTrue()
        ->and(Position::where('name', 'QC Analyst')->exists())->toBeTrue();
});

it('hides the generate action until the draft is complete', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    $draft = ContractDraft::factory()->create(['ktp_number' => null]);

    Livewire::test(EditContractDraft::class, ['record' => $draft->id])
        ->assertActionHidden('generate');
});

it('hides the onboard action until the PKWT has been generated', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    $draft = ContractDraft::factory()->create();

    Livewire::test(EditContractDraft::class, ['record' => $draft->id])
        ->assertActionHidden('onboard');
});

it('denies the contract drafts list to a user without an HR role', function () {
    $this->actingAs(contractRoleUser('employee'));

    $this->get('/admin/contract-drafts')->assertForbidden();
});

it('allows an HR manager to open the contract drafts list', function () {
    $this->actingAs(contractRoleUser('hr_manager'));

    $this->get('/admin/contract-drafts')->assertOk();
});
