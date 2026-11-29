<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Illuminate\Http\Response;

class CertificateVerificationController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(?string $certificate = null): Response
    {
        $registration = null;
        if ($certificate !== null) {
            $registration = Registration::query()->where('certificate_id', $certificate)->firstOrFail([
                'full_name', 'profession', 'organisation', 'certificate_id', 'certificate_number', 'certificate_issued_at', 'checked_in_at', 'status',
            ]);
            abort_unless($registration->hasVerifiableCertificate(), 404);
        }

        return response()->view('certificates.verify', ['registration' => $registration], 200, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
