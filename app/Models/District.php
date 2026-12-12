<?php

namespace App\Models;

use Database\Factories\DistrictFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A kecamatan in the regency.
 *
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
class District extends Model
{
    /** @use HasFactory<DistrictFactory> */
    use HasFactory, LogsActivity;

    /**
     * The 18 kecamatan of Kabupaten Kutai Timur, seeded as starting data.
     */
    public const KUTAI_TIMUR = [
        'Batu Ampar', 'Bengalon', 'Busang', 'Kaliorang', 'Karangan', 'Kaubun',
        'Kongbeng', 'Long Mesangat', 'Muara Ancalong', 'Muara Bengkal', 'Muara Wahau',
        'Rantau Pulung', 'Sandaran', 'Sangatta Selatan', 'Sangatta Utara', 'Sangkulirang',
        'Telen', 'Teluk Pandan',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('referensi')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    /**
     * @return HasMany<Village, $this>
     */
    public function villages(): HasMany
    {
        return $this->hasMany(Village::class)->orderBy('name');
    }
}
