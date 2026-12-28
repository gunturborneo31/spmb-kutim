<?php

namespace App\Models;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An achievement claimed by the applicant. Points are only given once a
 * verifier approves the certificate (phase 4).
 *
 * @property int $id
 * @property int $registration_id
 * @property string $name
 * @property AchievementLevel $level
 * @property AchievementCategory $category
 * @property int $rank
 * @property int $year
 * @property string $certificate_path
 * @property int|null $points
 * @property bool|null $is_approved
 */
#[Fillable(['name', 'level', 'category', 'rank', 'year', 'certificate_path'])]
class RegistrationAchievement extends Model
{
    protected function casts(): array
    {
        return [
            'level' => AchievementLevel::class,
            'category' => AchievementCategory::class,
            'rank' => 'integer',
            'year' => 'integer',
            'points' => 'integer',
            'is_approved' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * Certificates are stored under a name whose extension is guessed from the file contents.
     */
    public function isImage(): bool
    {
        return in_array(strtolower(pathinfo($this->certificate_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    }
}
