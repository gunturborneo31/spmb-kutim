<?php

use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\OriginSchool;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

test('an origin school is created', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.reference.origin-schools')
        ->call('create')
        ->set('npsn', '30400001')
        ->set('name', 'SD Negeri 001 Bengalon')
        ->set('status', SchoolStatus::Public->value)
        ->set('district', 'Bengalon')
        ->call('save')
        ->assertHasNoErrors();

    expect(OriginSchool::firstWhere('npsn', '30400001')->name)->toBe('SD Negeri 001 Bengalon');
});

test('the npsn must be 8 digits and unique', function (string $npsn, string $rule) {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    OriginSchool::factory()->create(['npsn' => '30400001']);

    Livewire::test('pages::admin.reference.origin-schools')
        ->call('create')
        ->set('npsn', $npsn)
        ->set('name', 'SD Contoh')
        ->set('status', SchoolStatus::Private->value)
        ->call('save')
        ->assertHasErrors(['npsn' => $rule]);
})->with([
    'too short' => ['3040', 'digits'],
    'already used' => ['30400001', 'unique'],
]);

test('a semicolon CSV from Excel is imported, updating existing schools and skipping bad rows', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    OriginSchool::factory()->create(['npsn' => '30400001', 'name' => 'Nama lama']);

    $csv = "\u{FEFF}npsn;nama;status;kecamatan;alamat\n"
        ."30400001;SD Negeri 001 Bengalon;Negeri;Bengalon;Jl. Poros\n"
        ."30400002;MI Swasta Al-Ikhlas;swasta;Bengalon;\n"
        ."123;Sekolah tanpa NPSN valid;negeri;;\n"
        ."30400003;SD Contoh;campuran;;\n";

    Livewire::test('pages::admin.reference.origin-schools')
        ->call('openImport')
        ->set('importFile', UploadedFile::fake()->createWithContent('sekolah.csv', $csv))
        ->call('import')
        ->assertHasNoErrors()
        ->assertSet('skippedRows', fn (array $rows) => array_keys($rows) === [4, 5]);

    expect(OriginSchool::count())->toBe(2)
        ->and(OriginSchool::firstWhere('npsn', '30400001')->name)->toBe('SD Negeri 001 Bengalon')
        ->and(OriginSchool::firstWhere('npsn', '30400002')->status)->toBe(SchoolStatus::Private)
        ->and(Activity::where('event', 'imported')->sole()->properties->only(['imported', 'skipped'])->all())
        ->toEqual(['imported' => 2, 'skipped' => 2]);
});

test('importing requires a CSV file', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.reference.origin-schools')
        ->call('openImport')
        ->set('importFile', UploadedFile::fake()->create('sekolah.pdf', 10, 'application/pdf'))
        ->call('import')
        ->assertHasErrors(['importFile']);
});
