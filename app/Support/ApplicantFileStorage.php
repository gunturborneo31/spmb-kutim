<?php

namespace App\Support;

use App\Models\Registration;
use Closure;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores applicant uploads on the private disk set in config/spmb.php. Photos are scaled
 * down to the configured maximum size and re-saved as JPEG so files from
 * phone cameras stay small; PDFs are stored as they are.
 */
class ApplicantFileStorage
{
    /**
     * Validation rules for an applicant upload. Photos may be large because
     * they are scaled down on save; PDFs are kept as they are, so they have
     * a smaller limit.
     *
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return [
            'required',
            'file',
            'mimes:jpg,jpeg,png,webp,pdf',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! $value instanceof UploadedFile) {
                    return;
                }

                $isPdf = $value->getMimeType() === 'application/pdf';
                $maxKilobytes = (int) config($isPdf ? 'spmb.upload_max_kilobytes' : 'spmb.upload_max_image_kilobytes');

                if ($value->getSize() > $maxKilobytes * 1024) {
                    $fail(__($isPdf ? 'File PDF maksimal :size MB. Coba unggah foto berkasnya saja.' : 'Foto maksimal :size MB.', [
                        'size' => round($maxKilobytes / 1024, 1),
                    ]));
                }
            },
        ];
    }

    /**
     * @return array{path: string, mime: string, size: int, original_name: string}
     */
    public function store(UploadedFile $file, Registration $registration, string $folder): array
    {
        $directory = "pendaftaran/{$registration->id}/{$folder}";
        $originalName = Str::limit($file->getClientOriginalName(), 200, '');

        $image = $this->loadImage($file);

        if ($image === null) {
            $path = $file->store($directory, config('spmb.disk'));

            return [
                'path' => (string) $path,
                'mime' => (string) $file->getMimeType(),
                'size' => (int) $file->getSize(),
                'original_name' => $originalName,
            ];
        }

        $image = $this->scaleDown($image, (int) config('spmb.max_image_dimension'));

        ob_start();
        imagejpeg($image, null, 82);
        $contents = (string) ob_get_clean();

        $path = $directory.'/'.Str::random(40).'.jpg';
        Storage::disk(config('spmb.disk'))->put($path, $contents);

        return [
            'path' => $path,
            'mime' => 'image/jpeg',
            'size' => strlen($contents),
            'original_name' => $originalName,
        ];
    }

    private function loadImage(UploadedFile $file): ?GdImage
    {
        $image = match ($file->getMimeType()) {
            'image/jpeg' => @imagecreatefromjpeg($file->getRealPath()),
            'image/png' => @imagecreatefrompng($file->getRealPath()),
            'image/webp' => @imagecreatefromwebp($file->getRealPath()),
            default => false,
        };

        return $image instanceof GdImage ? $image : null;
    }

    private function scaleDown(GdImage $image, int $maxDimension): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxDimension / max($width, $height));

        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        // Paint a white background so transparent PNGs don't turn black as JPEG.
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $canvas;
    }
}
