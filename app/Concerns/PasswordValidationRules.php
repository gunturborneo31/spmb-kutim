<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords. Applicants (often parents on a phone) get the
     * simpler applicant rule; staff keep the stricter application default.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function passwordRules(bool $forApplicant = false): array
    {
        return ['required', 'string', $forApplicant ? $this->applicantPasswordRule() : Password::default(), 'confirmed'];
    }

    /**
     * At least 8 characters with a letter and a number; symbols are not required.
     * Production also rejects passwords known from public data breaches.
     */
    protected function applicantPasswordRule(): Password
    {
        $rule = Password::min(8)->letters()->numbers();

        return app()->isProduction() ? $rule->uncompromised() : $rule;
    }

    /**
     * Get the validation rules used to validate the current password.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function currentPasswordRules(): array
    {
        return ['required', 'string', 'current_password'];
    }
}
