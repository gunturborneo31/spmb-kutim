<?php

namespace App\Http\Controllers;

use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a school's images from private storage. The logo is public; the
 * stamp and the principal's signature need the Pengaturan permission for
 * that school.
 */
class SchoolImageController extends Controller
{
    public function __invoke(Request $request, School $school, string $image): StreamedResponse
    {
        abort_unless(array_key_exists($image, School::IMAGES), 404);

        if ($image !== 'logo_path') {
            abort_unless($request->user()?->can('pengaturan.lihat') && $request->user()->canAccessSchool($school->id), 403);
        }

        $path = $school->{$image};
        $disk = Storage::disk(config('spmb.disk'));

        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => $image === 'logo_path' ? 'public, max-age=3600' : 'private, no-store',
        ]);
    }
}
