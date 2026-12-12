<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An uploaded file ("berkas"), stored on the private "local" disk.
 *
 * @property int $id
 * @property int $registration_id
 * @property DocumentType $type
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size
 * @property DocumentStatus $status
 * @property string|null $note
 */
#[Fillable(['type', 'path', 'original_name', 'mime', 'size'])]
class RegistrationDocument extends Model
{
    protected $attributes = [
        'status' => 'menunggu',
    ];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => DocumentStatus::class,
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}
