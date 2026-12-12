<?php

namespace App\Enums;

/**
 * How a registration was made: online by the applicant, or offline at the school by an operator.
 */
enum RegistrationChannel: string
{
    case Online = 'daring';
    case Offline = 'luring';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Daring',
            self::Offline => 'Luring',
        };
    }

    /**
     * Code placed in the registration number (see config/spmb.php).
     */
    public function code(): string
    {
        return (string) config("spmb.registration_number_codes.{$this->value}");
    }
}
