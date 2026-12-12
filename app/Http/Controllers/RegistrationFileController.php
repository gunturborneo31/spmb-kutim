<?php

namespace App\Http\Controllers;

use App\Models\RegistrationAchievement;
use App\Models\RegistrationDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams applicant files from private storage to the applicant and to staff.
 */
class RegistrationFileController extends Controller
{
    public function document(RegistrationDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document->registration);

        return $this->stream($document->path);
    }

    public function achievement(RegistrationAchievement $achievement): StreamedResponse
    {
        Gate::authorize('view', $achievement->registration);

        return $this->stream($achievement->certificate_path);
    }

    private function stream(string $path): StreamedResponse
    {
        abort_unless(Storage::disk(config('spmb.disk'))->exists($path), 404);

        return Storage::disk(config('spmb.disk'))->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
