<?php

namespace App\Services;

use App\Models\Registration;
use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\FontMetrics;
use Dompdf\Options;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use FontLib\Font;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParticipationCertificatePdf
{
    private const float NAME_WIDTH = 440;

    private const float NAME_SIZE = 46;

    private const float NAME_BOTTOM = 324.5;

    private const array INK = [0.21, 0.15, 0.12];

    /** @var array<string, array{center: int, lines: list<string>}> */
    private const array SIGNERS = [
        'jose-k-george' => ['center' => 145, 'lines' => ['Dr. Jose K George', 'Medical Director', 'Devi Eye Hospitals']],
        'sanjay-raju' => ['center' => 289, 'lines' => ['Dr. Sanjay Raju', 'Medical Officer', 'Devi Eye Hospital', 'Sasthamcotta']],
        'anwer-shakeeb' => ['center' => 553, 'lines' => ['Dr. Anwer Shakeeb', 'President', 'Indian Optometrists', 'Association (IOA)']],
        'cs-sumesh' => ['center' => 697, 'lines' => ['C. S. Sumesh', 'Managing Director', 'Devi Eye Hospitals']],
    ];

    public function render(Registration $registration): string
    {
        return $this->renderPrintSheet([$registration]);
    }

    /** @param list<Registration> $registrations */
    public function renderPrintSheet(array $registrations): string
    {
        if (! class_exists(Dompdf::class)) {
            throw ValidationException::withMessages(['certificate' => 'The PDF service is not configured yet. Please contact your system administrator.']);
        }
        $cacheDirectory = storage_path('framework/cache');
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('chroot', public_path('images'));
        $options->set('fontCache', $cacheDirectory);
        $options->set('tempDir', $cacheDirectory);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', 'landscape');

        $fonts = $pdf->getFontMetrics();
        $writer = new PngWriter;
        $certificatePages = [];
        foreach ($registrations as $registration) {
            if (! $registration->canIssueCertificate()) {
                throw ValidationException::withMessages(['certificate' => 'Certificates are available only for delegates with an active registration.']);
            }

            $issued = $registration->hasVerifiableCertificate();
            $verificationParameters = $issued ? ['certificate' => $registration->certificate_id] : [];
            $verificationUrl = rtrim((string) config('app.url'), '/').route('certificates.verify', $verificationParameters, absolute: false);
            $certificateNumber = $issued ? $registration->certificate_number : null;
            $certificateNumberSize = 7;
            if ($issued) {
                $numberWidth = $fonts->getTextWidth($certificateNumber, $fonts->getFont('DejaVu Sans'), $certificateNumberSize);
                $certificateNumberSize *= min(1, 176 / max(1, $numberWidth));
            }

            $certificatePages[] = [
                'verificationUrl' => $verificationUrl,
                'verificationQr' => $writer->write(new QrCode(
                    data: $verificationUrl, errorCorrectionLevel: ErrorCorrectionLevel::Medium, size: 320, margin: 40,
                ))->getDataUri(),
                'certificateNumber' => $certificateNumber,
                'certificateNumberSize' => $certificateNumberSize,
            ];
        }

        $artwork = 'file://'.realpath(public_path('images/visionx-2026-certificate-template.png'));
        $pdf->loadHtml(view('certificates.participation', [
            'registration' => $registrations[0],
            'certificatePages' => $certificatePages,
            'artwork' => $artwork,
        ])->render(), 'UTF-8');
        $pdf->render();
        $signatureImages = $this->signatureImages();
        $pdf->getCanvas()->page_script(function (int $pageNumber, int $pageCount, Canvas $canvas, FontMetrics $fonts) use ($registrations, $signatureImages, $artwork): void {
            $this->drawCertificateDetails($canvas, $fonts, $registrations[$pageNumber - 1]);
            $this->drawSignatures($canvas, $fonts->getFont('DejaVu Serif'), $signatureImages);
            $this->positionFooter($canvas, $artwork);
        });

        return $pdf->output();
    }

    private function drawCertificateDetails(Canvas $canvas, FontMetrics $fonts, Registration $registration): void
    {
        $name = Str::squish($registration->full_name);
        $handwritingFont = resource_path('fonts/Kalam-Regular');
        $usesHandwritingFont = array_all(mb_str_split($name), fn (string $character): bool => $canvas->font_supports_char($handwritingFont, $character));
        $nameFont = $usesHandwritingFont ? $handwritingFont : $fonts->getFont('DejaVu Serif', 'italic');

        $canvas->filled_rectangle(196.5, 259.5, 454.5, 68.3, [254 / 255, 254 / 255, 254 / 255]);
        $this->drawName($canvas, $name, $nameFont, $usesHandwritingFont ? self::NAME_SIZE : 31);

        $canvas->filled_rectangle(68, 347.5, 706, 69, [254 / 255, 253 / 255, 253 / 255]);
        $statementFont = $fonts->getFont('DejaVu Serif');
        $statement = [
            'For successfully participating in the VisionX 2026 Optometry CME Programme',
            'conducted on Sunday, 6 December 2026 at Gemini Heights Auditorium, Sasthamcotta,',
            'in association with Devi Eye Hospital and Indian Optometrists Association Kerala.',
            'The participant is awarded 10 CME Credit Points approved by IOA for successful participation in the programme.',
        ];
        foreach ($statement as $line => $text) {
            $this->drawCenteredLine($canvas, $text, $statementFont, 11, 362 + $line * 15, self::INK);
        }
    }

    /** @return array<string, array{path: string, width: float, height: float}> */
    private function signatureImages(): array
    {
        $disk = Storage::disk('local');
        $images = [];
        foreach (array_keys(self::SIGNERS) as $signer) {
            foreach (['png', 'jpg', 'jpeg'] as $extension) {
                $file = 'certificate-signatures/'.$signer.'.'.$extension;
                if (! $disk->exists($file)) {
                    continue;
                }

                $path = $disk->path($file);
                $size = @getimagesize($path);
                if ($size === false || $size[0] < 1 || $size[1] < 1 || ! in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
                    continue;
                }

                $scale = min(112 / $size[0], 36 / $size[1]);
                $images[$signer] = ['path' => $path, 'width' => $size[0] * $scale, 'height' => $size[1] * $scale];
                break;
            }
        }

        return $images;
    }

    /** @param array<string, array{path: string, width: float, height: float}> $images */
    private function drawSignatures(Canvas $canvas, string $font, array $images): void
    {
        $canvas->filled_rectangle(139, 468, 187, 26, [253 / 255, 252 / 255, 251 / 255]);
        $canvas->filled_rectangle(518, 468, 188, 26, [253 / 255, 253 / 255, 253 / 255]);

        foreach (self::SIGNERS as $signer => ['center' => $center, 'lines' => $lines]) {
            if (isset($images[$signer])) {
                ['path' => $path, 'width' => $width, 'height' => $height] = $images[$signer];
                $canvas->image($path, $center - $width / 2, 466 - $height, $width, $height);
            }

            $canvas->line($center - 56, 470, $center + 56, 470, self::INK, 0.65);
            foreach ($lines as $index => $line) {
                $size = $index === 0 ? 11.5 : 9.25;
                $this->drawCenteredLine($canvas, $line, $font, $size, 483 + $index * 10.5, self::INK, $center);
            }
        }
    }

    private function positionFooter(Canvas $canvas, string $artwork): void
    {
        $left = 226;
        $top = 518;
        $width = 394;
        $height = 16;
        $offset = 7;

        $canvas->clipping_rectangle($left, $top, $width, $height);
        $canvas->image($artwork, 0, 18, $canvas->get_width(), $canvas->get_height());
        $canvas->clipping_end();

        $canvas->clipping_rectangle($left, $top + $offset, $width, $height);
        $canvas->image($artwork, 0, $offset, $canvas->get_width(), $canvas->get_height());
        $canvas->clipping_end();
    }

    private function drawName(Canvas $canvas, string $name, string $font, float $maximumSize): void
    {
        $size = $this->fitName($canvas, [$name], $font, $maximumSize);
        if ($size >= 29) {
            $this->drawCenteredLine($canvas, $name, $font, $size, $this->nameBaseline($canvas, $name, $font, $size));

            return;
        }

        $lines = $this->splitName($name);
        $size = $this->fitName($canvas, $lines, $font, 23);
        $baseline = $this->nameBaseline($canvas, $lines[1], $font, $size);
        $this->drawCenteredLine($canvas, $lines[0], $font, $size, $baseline - $size * 1.1);
        $this->drawCenteredLine($canvas, $lines[1], $font, $size, $baseline);
    }

    private function nameBaseline(Canvas $canvas, string $line, string $font, float $size): float
    {
        $fontFile = Font::load($font.'.ttf');
        try {
            $glyphByCharacter = $fontFile->getUnicodeCharMap();
            $glyphs = $fontFile->getData('glyf');
            $lowestPoint = 0;
            foreach (mb_str_split($line) as $character) {
                $glyph = $glyphs[$glyphByCharacter[mb_ord($character)] ?? 0];
                if ($glyph->raw === '') {
                    continue;
                }

                $glyph->parseData();
                $lowestPoint = min($lowestPoint, $glyph->yMin);
            }
            $descent = -$lowestPoint * $size / $fontFile->getData('head', 'unitsPerEm');
        } finally {
            $fontFile->close();
        }

        $canvasBaselineOffset = $canvas->get_font_height($font, $size) - $canvas->get_font_baseline($font, $size);

        return self::NAME_BOTTOM - $descent + $canvasBaselineOffset;
    }

    /** @param list<string> $lines */
    private function fitName(Canvas $canvas, array $lines, string $font, float $maximumSize): float
    {
        $widest = max(array_map(fn (string $line): float => $canvas->get_text_width($line, $font, $maximumSize), $lines));

        return $maximumSize * min(1, self::NAME_WIDTH / max(1, $widest));
    }

    /** @return array{string, string} */
    private function splitName(string $name): array
    {
        $midpoint = intdiv(mb_strlen($name), 2);
        $before = mb_strrpos(mb_substr($name, 0, $midpoint), ' ');
        $after = mb_strpos($name, ' ', $midpoint);
        $split = $after === false ? ($before === false ? $midpoint : $before) : $after;
        if ($before !== false && $midpoint - $before < $split - $midpoint) {
            $split = $before;
        }

        return [rtrim(mb_substr($name, 0, $split)), ltrim(mb_substr($name, $split))];
    }

    /** @param array{float, float, float} $color */
    private function drawCenteredLine(Canvas $canvas, string $line, string $font, float $size, float $baseline, array $color = [150 / 255, 103 / 255, 5 / 255], ?float $center = null): void
    {
        $width = $canvas->get_text_width($line, $font, $size);
        $canvas->text(($center ?? $canvas->get_width() / 2) - $width / 2, $baseline - $canvas->get_font_height($font, $size),
            $line, $font, $size, $color);
    }
}
