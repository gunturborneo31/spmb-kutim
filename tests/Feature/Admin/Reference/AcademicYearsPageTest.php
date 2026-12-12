<?php

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\AdmissionPath;
use App\Models\User;
use Livewire\Livewire;

function fillAcademicYearForm($component, array $overrides = [])
{
    $values = [
        'name' => '2027/2028',
        'total_quota' => '280',
        'registration_starts_on' => '2027-06-23',
        'registration_ends_on' => '2027-06-25',
        'selection_starts_on' => '2027-06-26',
        'selection_ends_on' => '2027-06-30',
        'announcement_on' => '2027-07-01',
        're_registration_starts_on' => '2027-07-02',
        're_registration_ends_on' => '2027-07-05',
        ...$overrides,
    ];

    foreach ($values as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

test('the first academic year created becomes the active one', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    fillAcademicYearForm(Livewire::test('pages::admin.reference.academic-years')->call('create'))
        ->call('save')
        ->assertHasNoErrors();

    $academicYear = AcademicYear::firstWhere('name', '2027/2028');

    expect($academicYear->is_active)->toBeTrue()
        ->and($academicYear->total_quota)->toBe(280)
        ->and($academicYear->paths)->toHaveCount(4);
});

test('the schedule must be in chronological order', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    fillAcademicYearForm(Livewire::test('pages::admin.reference.academic-years')->call('create'), [
        'selection_starts_on' => '2027-06-20',
    ])
        ->call('save')
        ->assertHasErrors(['selection_starts_on' => 'after_or_equal']);
});

test('the name must look like 2027/2028', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    fillAcademicYearForm(Livewire::test('pages::admin.reference.academic-years')->call('create'), ['name' => '2027'])
        ->call('save')
        ->assertHasErrors(['name' => 'regex']);
});

test('the active academic year can not be deleted', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    $academicYear = AcademicYear::factory()->active()->create();

    Livewire::test('pages::admin.reference.academic-years')->call('delete', $academicYear->id);

    expect($academicYear->fresh())->not->toBeNull();
});

test('an inactive academic year is deleted with its paths', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    $academicYear = AcademicYear::factory()->create();

    Livewire::test('pages::admin.reference.academic-years')->call('delete', $academicYear->id);

    expect($academicYear->fresh())->toBeNull()
        ->and(AdmissionPath::where('academic_year_id', $academicYear->id)->exists())->toBeFalse();
});

test('staff without the reference permission can not open the page', function () {
    $this->actingAs(User::factory()->withRole(Role::Verifier)->create())
        ->get(route('admin.reference.academic-years'))
        ->assertForbidden();
});
