<?php

use App\Enums\Role;
use App\Models\District;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('a village is added to the chosen kecamatan once', function () {
    $district = District::factory()->create();
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.reference.regions')
        ->call('selectDistrict', $district->id)
        ->set('villageName', 'Sepaso')
        ->call('addVillage')
        ->assertHasNoErrors()
        ->set('villageName', 'Sepaso')
        ->call('addVillage')
        ->assertHasErrors(['villageName' => 'unique']);

    expect($district->villages()->pluck('name')->all())->toBe(['Sepaso']);
});

test('villages are imported from a CSV, creating unknown kecamatan', function () {
    District::factory()->create(['name' => 'Bengalon']);
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    $csv = "kecamatan;desa\nBengalon;Sepaso\nBengalon;Sepaso\nKecamatan Baru;Desa Baru\n;Tanpa kecamatan\n";

    Livewire::test('pages::admin.reference.regions')
        ->call('openImport')
        ->set('importFile', UploadedFile::fake()->createWithContent('desa.csv', $csv))
        ->call('import')
        ->assertSet('skippedRows', fn (array $rows) => array_keys($rows) === [5]);

    expect(Village::count())->toBe(2)
        ->and(District::where('name', 'Kecamatan Baru')->exists())->toBeTrue();
});

test('school staff can view but not change the regions', function () {
    $district = District::factory()->create();
    $this->actingAs(User::factory()->withRole(Role::AdminSpmb)->create());

    Livewire::test('pages::admin.reference.regions')
        ->call('selectDistrict', $district->id)
        ->set('villageName', 'Sepaso')
        ->call('addVillage')
        ->assertForbidden();
});
