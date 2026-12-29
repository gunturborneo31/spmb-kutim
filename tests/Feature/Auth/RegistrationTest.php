<?php

use App\Enums\Role;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new applicants can register without an email address', function () {
    $response = $this->post(route('register.store'), [
        'nisn' => '0123456789',
        'name' => 'Siti Aminah',
        'birth_date' => now()->subYears(12)->toDateString(),
        'phone' => '081234567890',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $user = User::firstWhere('nisn', '0123456789');

    expect($user->hasRole(Role::Applicant->value))->toBeTrue()
        ->and($user->email)->toBeNull();
});

test('a new applicant can open the applicant area right away without verifying anything', function () {
    $this->post(route('register.store'), [
        'nisn' => '0123456789',
        'name' => 'Siti Aminah',
        'birth_date' => now()->subYears(12)->toDateString(),
        'phone' => '081234567890',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ]);

    $this->get(route('pendaftar.beranda'))->assertOk();
});

test('applicant passwords need at least 8 characters with a letter and a number but no symbol', function (string $password, bool $isAccepted) {
    $response = $this->post(route('register.store'), [
        'nisn' => '0123456789',
        'name' => 'Siti Aminah',
        'birth_date' => now()->subYears(12)->toDateString(),
        'phone' => '081234567890',
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    $isAccepted
        ? $response->assertSessionHasNoErrors()
        : $response->assertSessionHasErrors('password');
})->with([
    'letters and numbers' => ['rahasia123', true],
    'too short' => ['abc1234', false],
    'letters only' => ['rahasiaku', false],
    'numbers only' => ['12345678', false],
]);
