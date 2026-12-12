<?php

namespace App\Models;

use App\Enums\GuardianType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A parent or guardian of the applicant ("orang_tua").
 *
 * @property int $id
 * @property int $registration_id
 * @property GuardianType $type
 * @property string $name
 * @property string|null $nik
 * @property int|null $birth_year
 * @property string|null $education
 * @property string|null $occupation
 * @property string|null $income
 * @property string|null $phone
 */
#[Fillable(['type', 'name', 'nik', 'birth_year', 'education', 'occupation', 'income', 'phone'])]
class Guardian extends Model
{
    protected function casts(): array
    {
        return [
            'type' => GuardianType::class,
            'birth_year' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
