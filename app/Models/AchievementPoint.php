<?php

namespace App\Models;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use Database\Factories\AchievementPointFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Points for an achievement by level, category and rank (1–7).
 *
 * @property int $id
 * @property AchievementLevel $level
 * @property AchievementCategory $category
 * @property int $rank
 * @property int $points
 */
#[Fillable(['level', 'category', 'rank', 'points'])]
class AchievementPoint extends Model
{
    /** @use HasFactory<AchievementPointFactory> */
    use HasFactory, LogsActivity;

    public const MAX_RANK = 7;

    protected function casts(): array
    {
        return [
            'level' => AchievementLevel::class,
            'category' => AchievementCategory::class,
            'rank' => 'integer',
            'points' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('referensi')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    public static function pointsFor(AchievementLevel $level, AchievementCategory $category, int $rank): ?int
    {
        return static::query()
            ->where('level', $level)
            ->where('category', $category)
            ->where('rank', $rank)
            ->value('points');
    }
}
