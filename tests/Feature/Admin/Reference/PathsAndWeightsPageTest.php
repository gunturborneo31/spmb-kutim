<?php

use App\Enums\PathType;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\User;
use Livewire\Livewire;

test('path percentages are saved when active paths add up to 100', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    $academicYear = AcademicYear::factory()->active()->create(['total_quota' => 100]);
    $paths = $academicYear->paths->keyBy(fn ($path) => $path->type->value);

    Livewire::test('pages::admin.reference.paths')
        ->assertSet('academicYearId', $academicYear->id)
        ->set("percentages.{$paths['domisili']->id}", 45)
        ->set("actives.{$paths['perpindahan']->id}", false)
        ->call('save')
        ->assertHasNoErrors();

    expect($academicYear->fresh()->quotas())->toBe([
        'domisili' => 45,
        'afirmasi' => 20,
        'perpindahan' => 0,
        'prestasi' => 35,
    ]);
});

test('path percentages are rejected when they do not add up to 100', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    $academicYear = AcademicYear::factory()->active()->create();
    $domicile = $academicYear->paths->firstWhere('type', PathType::Domicile);

    Livewire::test('pages::admin.reference.paths')
        ->set("percentages.{$domicile->id}", 50)
        ->call('save')
        ->assertHasErrors(['percentages']);

    expect($domicile->fresh()->percentage)->toBe(40);
});

test('weights are saved when each path adds up to 100', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    $academicYear = AcademicYear::factory()->active()->create();
    $achievement = $academicYear->paths->firstWhere('type', PathType::Achievement);

    Livewire::test('pages::admin.reference.weights')
        ->set("weights.{$achievement->id}.weight_grade", 40)
        ->set("weights.{$achievement->id}.weight_achievement", 40)
        ->set("weights.{$achievement->id}.weight_test", 20)
        ->call('save')
        ->assertHasNoErrors();

    $achievement->refresh();

    expect([$achievement->weight_grade, $achievement->weight_achievement, $achievement->weight_test])->toBe([40, 40, 20]);
});

test('weights are rejected when a path does not add up to 100', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    $academicYear = AcademicYear::factory()->active()->create();
    $domicile = $academicYear->paths->firstWhere('type', PathType::Domicile);

    Livewire::test('pages::admin.reference.weights')
        ->set("weights.{$domicile->id}.weight_grade", 10)
        ->call('save')
        ->assertHasErrors(["weights.{$domicile->id}"]);

    expect($domicile->fresh()->weight_grade)->toBe(0);
});

test('saving paths requires the update permission', function () {
    $admin = User::factory()->withRole(Role::Verifier)->create();
    $admin->givePermissionTo('referensi.lihat');
    $this->actingAs($admin);
    AcademicYear::factory()->active()->create();

    Livewire::test('pages::admin.reference.paths')
        ->call('save')
        ->assertForbidden();
});
