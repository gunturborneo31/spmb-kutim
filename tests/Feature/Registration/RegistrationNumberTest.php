<?php

use App\Enums\RegistrationStatus;
use App\Models\AcademicYear;
use App\Models\Registration;

test('registration numbers keep counting past 9999', function () {
    $academicYear = AcademicYear::factory()->create();
    $prefix = substr($academicYear->name, 0, 4).'-01-';

    foreach (['9998', '9999', '10000'] as $sequence) {
        Registration::factory()->for($academicYear)->submitted()->create(['registration_number' => $prefix.$sequence]);
    }

    $registration = Registration::factory()->for($academicYear)->create();
    $registration->submit();

    expect($registration->refresh()->registration_number)->toBe($prefix.'10001')
        ->and($registration->status)->toBe(RegistrationStatus::Submitted);
});
