<?php

namespace App\Models;

use App\Enums\SchoolStatus;
use Database\Factories\OriginSchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * An elementary school ("asal sekolah") applicants come from.
 *
 * @property int $id
 * @property string $npsn
 * @property string $name
 * @property SchoolStatus $status
 * @property string|null $district
 * @property string|null $address
 */
#[Fillable(['npsn', 'name', 'status', 'district', 'address'])]
class OriginSchool extends Model
{
    /** @use HasFactory<OriginSchoolFactory> */
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'status' => SchoolStatus::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('referensi')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
