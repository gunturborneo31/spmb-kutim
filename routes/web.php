<?php

use App\Enums\Ability;
use App\Enums\Module;
use App\Enums\Role;
use App\Http\Controllers\RegistrationFileController;
use App\Http\Controllers\RegistrationProofController;
use App\Http\Controllers\SchoolImageController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('sekolah/{school}/gambar/{image}', SchoolImageController::class)->name('school-image');

Route::livewire('hasil', 'pages::public.result-check')->name('result-check');
Route::livewire('pengumuman', 'pages::public.announcement')->name('announcement');
Route::livewire('bantuan', 'pages::public.help')->name('help');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', fn (Request $request): RedirectResponse => redirect()->route($request->user()->homeRoute()))
        ->name('dashboard');

    Route::get('berkas/{document}', [RegistrationFileController::class, 'document'])->name('registration-files.document');
    Route::get('prestasi/{achievement}/sertifikat', [RegistrationFileController::class, 'achievement'])->name('registration-files.achievement');

    Route::middleware('role:'.Role::Applicant->value)
        ->prefix('pendaftar')
        ->name('pendaftar.')
        ->group(function () {
            Route::livewire('/', 'pages::pendaftar.beranda')->name('beranda');
            Route::livewire('formulir', 'pages::pendaftar.formulir')->name('formulir');
            Route::get('bukti', RegistrationProofController::class)->name('bukti');
        });

    Route::middleware('role:'.implode('|', Role::staffValues()))
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::livewire('/', 'pages::admin.dashboard')->name('dashboard');

            Route::middleware('permission:'.Module::Reference->permission(Ability::View))
                ->prefix('referensi')
                ->name('reference.')
                ->group(function () {
                    Route::livewire('tahun-pelajaran', 'pages::admin.reference.academic-years')->name('academic-years');
                    Route::livewire('jalur', 'pages::admin.reference.paths')->name('paths');
                    Route::livewire('bobot', 'pages::admin.reference.weights')->name('weights');
                    Route::livewire('poin-jarak', 'pages::admin.reference.distance-points')->name('distance-points');
                    Route::livewire('poin-prestasi', 'pages::admin.reference.achievement-points')->name('achievement-points');
                    Route::livewire('asal-sekolah', 'pages::admin.reference.origin-schools')->name('origin-schools');
                    Route::livewire('wilayah', 'pages::admin.reference.regions')->name('regions');
                });

            Route::livewire('sekolah', 'pages::admin.schools')
                ->middleware('permission:'.Module::School->permission(Ability::View))
                ->name('schools');

            Route::middleware('permission:'.Module::Applicant->permission(Ability::View))
                ->prefix('peserta')
                ->name('registrations')
                ->group(function () {
                    Route::livewire('/', 'pages::admin.registrations.index');
                    Route::livewire('luring', 'pages::admin.registrations.offline')
                        ->middleware('permission:'.Module::Applicant->permission(Ability::Create))
                        ->name('.offline');
                    Route::livewire('{registration}', 'pages::admin.registrations.show')->name('.show');
                    Route::get('{registration}/bukti', RegistrationProofController::class)->name('.proof');
                });

            Route::livewire('seleksi', 'pages::admin.selection')
                ->middleware('permission:'.Module::Selection->permission(Ability::View))
                ->name('selection');

            Route::livewire('statistik', 'pages::admin.statistics')
                ->middleware('permission:'.Module::Statistic->permission(Ability::View))
                ->name('statistics');

            Route::livewire('pengaturan/sekolah/{school?}', 'pages::admin.settings.school-profile')
                ->middleware('permission:'.Module::Setting->permission(Ability::View))
                ->name('settings.school');

            Route::livewire('pengguna', 'pages::admin.users')
                ->middleware('permission:'.Module::User->permission(Ability::View))
                ->name('users');

            Route::livewire('hak-akses', 'pages::admin.roles')
                ->middleware('permission:'.Module::User->permission(Ability::View))
                ->name('roles');

            Route::livewire('log', 'pages::admin.audit-log')
                ->middleware('permission:'.Module::AuditLog->permission(Ability::View))
                ->name('audit-log');
        });
});

require __DIR__.'/settings.php';
