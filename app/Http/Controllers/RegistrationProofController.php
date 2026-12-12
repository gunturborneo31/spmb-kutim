<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * The printable registration slip ("bukti pendaftaran") with a QR code
 * pointing to the public result check page. Headed by the regency organizer
 * and the first-choice school's logo.
 */
class RegistrationProofController extends Controller
{
    public function __invoke(Request $request, ?Registration $registration = null): Response
    {
        $registration ??= $request->user()->currentRegistration();

        abort_if($registration === null || $registration->registration_number === null, 404);
        Gate::authorize('view', $registration);

        $registration->load('applicant', 'admissionPath', 'originSchool', 'academicYear', 'documents', 'choices.school');
        $firstSchool = $registration->firstChoice()?->school;

        $qrUrl = route('result-check', ['nomor' => $registration->registration_number]);
        $qrPng = (new Writer(new GDLibRenderer(220, 1)))->writeString($qrUrl);

        $pdf = Pdf::loadView('pdf.registration-proof', [
            'registration' => $registration,
            'logo' => $this->imageDataUri($firstSchool?->logo_path),
            'qrCode' => 'data:image/png;base64,'.base64_encode($qrPng),
            'qrUrl' => $qrUrl,
        ])->setPaper('a4');

        return $pdf->stream("bukti-pendaftaran-{$registration->registration_number}.pdf");
    }

    private function imageDataUri(?string $path): ?string
    {
        if ($path === null || ! Storage::disk(config('spmb.disk'))->exists($path)) {
            return null;
        }

        return 'data:'.Storage::disk(config('spmb.disk'))->mimeType($path).';base64,'.base64_encode((string) Storage::disk(config('spmb.disk'))->get($path));
    }
}
