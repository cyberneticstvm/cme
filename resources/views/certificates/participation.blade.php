<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>VISION X 2026 | Certificate of Participation</title>
    <meta name="author" content="VISION X 2026 Organising Team">
    <meta name="description" content="{{ $registration->full_name }} | {{ $registration->organisation }} | Registration ID {{ $registration->reference }} | Certificate {{ $registration->certificate_number ?? 'VX26-PC-'.$registration->reference }}">
    <style>
        @page { margin: 0; }
        body { margin: 0; }
        .certificate-artwork { position: fixed; top: 0; left: 0; width: 841.89pt; height: 595.28pt; }
        .certificate-page { position: relative; height: 594pt; }
        .certificate-page + .certificate-page { page-break-before: always; }
        .certificate-verification { position: absolute; top: 419pt; left: 330.945pt; width: 180pt; height: 95pt; text-align: center; font: 8pt/11pt "DejaVu Sans", sans-serif; color: #092d62; }
        .certificate-qr { position: absolute; top: 0; left: 55pt; display: block; width: 70pt; height: 70pt; }
        .certificate-qr img { display: block; width: 70pt; height: 70pt; }
        .certificate-verification-caption, .certificate-preview-note { position: absolute; left: 0; width: 180pt; white-space: nowrap; }
        .certificate-verification-caption { top: 72pt; }
        .certificate-preview-note { top: 83pt; font-size: 7pt; }
    </style>
</head>
<body>
    <img class="certificate-artwork" src="{{ $artwork ?? 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/visionx-2026-certificate-template.png'))) }}" alt="VISION X 2026 Certificate of Participation">
    @foreach($certificatePages ?? [] as $page)
        <div class="certificate-page">
            <div class="certificate-verification">
                <a class="certificate-qr" href="{{ $page['verificationUrl'] }}">
                    <img src="{{ $page['verificationQr'] }}" alt="{{ $page['certificateNumber'] !== null ? 'Certificate verification QR code' : 'Certificate preview QR code' }}">
                </a>
                @if($page['certificateNumber'] !== null)
                    <span class="certificate-verification-caption" style="font-size: {{ $page['certificateNumberSize'] }}pt">{{ $page['certificateNumber'] }}</span>
                @else
                    <span class="certificate-verification-caption">Preview QR</span>
                    <span class="certificate-preview-note">Verification available after issuance</span>
                @endif
            </div>
        </div>
    @endforeach
</body>
</html>
