<?php

namespace App\Http\Controllers;

use App\Models\RegistrationAchievement;
use App\Models\RegistrationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams applicant files from private storage to the applicant and to staff.
 */
class RegistrationFileController extends Controller
{
    public function document(Request $request, RegistrationDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document->registration);

        return $this->stream($document->path, $document->original_name, $request->boolean('unduh'));
    }

    public function achievement(Request $request, RegistrationAchievement $achievement): StreamedResponse
    {
        Gate::authorize('view', $achievement->registration);

        return $this->stream($achievement->certificate_path, basename($achievement->certificate_path), $request->boolean('unduh'));
    }

    /**
     * Shows the file in the browser, or sends it as a download when the "unduh" query flag is set.
     */
    private function stream(string $path, string $name, bool $asDownload): StreamedResponse
    {
        abort_unless(Storage::disk(config('spmb.disk'))->exists($path), 404);

        return Storage::disk(config('spmb.disk'))->response($path, $name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $asDownload ? 'attachment' : 'inline');
    }
}
