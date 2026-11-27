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
        .certificate-artwork { position: absolute; top: 0; left: 0; width: 841.89pt; height: 595.28pt; }
    </style>
</head>
<body>
    <img class="certificate-artwork" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/visionx-2026-certificate-template.png'))) }}" alt="VISION X 2026 Certificate of Participation">
</body>
</html>
