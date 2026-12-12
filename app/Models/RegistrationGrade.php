<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Report card average for one semester (1–5).
 *
 * @property int $id
 * @property int $registration_id
 * @property int $semester
 * @property string $average
 */
#[Fillable(['semester', 'average'])]
class RegistrationGrade extends Model
{
    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'average' => 'decimal:2',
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
