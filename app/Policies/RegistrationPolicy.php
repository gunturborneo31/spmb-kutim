<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

/**
 * School staff only reach registrations that chose their school; regency
 * (Dinas) staff reach every registration. Data is verified by the
 * first-choice school so each form is checked once.
 */
class RegistrationPolicy
{
    /**
     * The applicant sees their own registration; staff need Data Peserta access.
     */
    public function view(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id
            || ($user->can('peserta.lihat') && $this->isInScope($user, $registration));
    }

    /**
     * Only the applicant edits the form, and only while it is open for changes.
     */
    public function update(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id && $registration->isEditable();
    }

    /**
     * Verify the data and files, or return the form for revision.
     */
    public function verify(User $user, Registration $registration): bool
    {
        return $user->can('verifikasi.ubah')
            && $registration->isVerifiable()
            && ($user->school_id === null || $registration->firstChoice()?->school_id === $user->school_id);
    }

    /**
     * Enter test and interview scores.
     */
    public function assess(User $user, Registration $registration): bool
    {
        return $user->can('penilaian.ubah')
            && $registration->submitted_at !== null
            && $this->isInScope($user, $registration);
    }

    /**
     * Record re-registration or withdrawal at the accepting school.
     */
    public function manageEnrollment(User $user, Registration $registration): bool
    {
        return $user->can('seleksi.ubah')
            && $registration->accepted_school_id !== null
            && $user->canAccessSchool($registration->accepted_school_id);
    }

    /**
     * Give the applicant a new password, for parents who forgot theirs and
     * have no email. School committees do this for applicants who chose
     * their school; Dinas staff for everyone.
     */
    public function resetPassword(User $user, Registration $registration): bool
    {
        return $user->can('peserta.ubah') && $this->isInScope($user, $registration);
    }

    private function isInScope(User $user, Registration $registration): bool
    {
        return $user->school_id === null
            || $registration->choices->contains('school_id', $user->school_id);
    }
}
