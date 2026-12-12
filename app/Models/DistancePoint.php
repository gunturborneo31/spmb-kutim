<?php

namespace App\Models;

use Database\Factories\DistancePointFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A distance band (home to school, in meters) and the points it scores.
 *
 * @property int $id
 * @property int $min_meters
 * @property int $max_meters
 * @property int $points
 */
#[Fillable(['min_meters', 'max_meters', 'points'])]
class DistancePoint extends Model
{
    /** @use HasFactory<DistancePointFactory> */
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'min_meters' => 'integer',
            'max_meters' => 'integer',
            'points' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('referensi')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    /**
     * Points for a distance, or null when no band covers it.
     */
    public static function pointsFor(int $meters): ?int
    {
        return static::query()
            ->where('min_meters', '<=', $meters)
            ->where('max_meters', '>=', $meters)
            ->value('points');
    }

    /**
     * Whether another band already covers part of the given range.
     */
    public static function overlaps(int $minMeters, int $maxMeters, ?int $ignoreId = null): bool
    {
        return static::query()
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('min_meters', '<=', $maxMeters)
            ->where('max_meters', '>=', $minMeters)
            ->exists();
    }
}
