<?php

use App\Enums\Role;
use App\Models\District;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('regency staff add a school and continue to its profile', function () {
    District::factory()->create(['name' => 'Sangatta Utara']);
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.schools')
        ->call('create')
        ->set('npsn', '30400111')
        ->set('name', 'SMP Negeri 1 Sangatta Utara')
        ->set('status', 'negeri')
        ->set('district', 'Sangatta Utara')
        ->set('capacity', '256')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.settings.school', ['school' => School::firstWhere('npsn', '30400111')]));

    expect(School::firstWhere('npsn', '30400111')->capacity)->toBe(256);
});

test('schools are imported from a CSV with capacity and coordinates', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    School::factory()->create(['npsn' => '30400111', 'name' => 'Nama lama']);

    $csv = "npsn;nama;status;kecamatan;alamat;daya_tampung;lintang;bujur\n"
        ."30400111;SMP Negeri 1 Sangatta Utara;negeri;Sangatta Utara;Jl. Soekarno Hatta;256;0,5103;117,5512\n"
        ."30400112;SMP IT Contoh;swasta;Sangatta Selatan;;64;;\n"
        ."30400113;SMP tanpa bujur;negeri;Bengalon;;;0.4;\n";

    Livewire::test('pages::admin.schools')
        ->call('openImport')
        ->set('importFile', UploadedFile::fake()->createWithContent('smp.csv', $csv))
        ->call('import')
        ->assertSet('skippedRows', fn (array $rows) => array_keys($rows) === [4]);

    $updated = School::firstWhere('npsn', '30400111');

    expect(School::count())->toBe(2)
        ->and($updated->name)->toBe('SMP Negeri 1 Sangatta Utara')
        ->and($updated->capacity)->toBe(256)
        ->and($updated->latitude)->toBe('0.5103000');
});

test('regency staff take a school out of SPMB', function () {
    $school = School::factory()->create();
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.schools')->call('toggleActive', $school->id);

    expect($school->refresh()->is_active)->toBeFalse();
});

test('school staff can not open the school list', function () {
    $this->actingAs(User::factory()->withRole(Role::Verifier)->create(['school_id' => School::factory()->create()->id]))
        ->get(route('admin.schools'))
        ->assertForbidden();
});
