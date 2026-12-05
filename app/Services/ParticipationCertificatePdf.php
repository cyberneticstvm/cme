<?php

namespace App\Services;

use App\Models\Registration;
use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use FontLib\Font;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParticipationCertificatePdf
{
    private const float NAME_WIDTH = 440;

    private const float NAME_SIZE = 46;

    private const float NAME_BOTTOM = 324.5;

    public function render(Registration $registration): string
    {
        if (! $registration->canIssueCertificate()) {
            throw ValidationException::withMessages(['certificate' => 'Certificates are available only for delegates with an active registration.']);
        }
        if (! class_exists(Dompdf::class)) {
            throw ValidationException::withMessages(['certificate' => 'The PDF service is not configured yet. Please contact your system administrator.']);
        }
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('chroot', public_path('images'));
        $options->set('fontCache', storage_path('framework/cache'));
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', 'landscape');

        $issued = $registration->hasVerifiableCertificate();
        $verificationParameters = $issued ? ['certificate' => $registration->certificate_id] : [];
        $verificationUrl = rtrim((string) config('app.url'), '/').route('certificates.verify', $verificationParameters, absolute: false);
        $verificationQr = (new PngWriter)->write(new QrCode(
            data: $verificationUrl, errorCorrectionLevel: ErrorCorrectionLevel::Medium, size: 320, margin: 40,
        ))->getDataUri();
        $fonts = $pdf->getFontMetrics();
        $certificateNumberSize = 7;
        if ($issued) {
            $numberWidth = $fonts->getTextWidth($registration->certificate_number, $fonts->getFont('DejaVu Sans'), $certificateNumberSize);
            $certificateNumberSize *= min(1, 176 / max(1, $numberWidth));
        }

        $pdf->loadHtml(view('certificates.participation', compact('registration', 'issued', 'verificationUrl', 'verificationQr', 'certificateNumberSize'))->render(), 'UTF-8');
        $pdf->render();

        $canvas = $pdf->getCanvas();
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
        ];
        foreach ($statement as $line => $text) {
            $this->drawCenteredLine($canvas, $text, $statementFont, 11, 362 + $line * 15, [0.21, 0.15, 0.12]);
        }

        return $pdf->output();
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
    private function drawCenteredLine(Canvas $canvas, string $line, string $font, float $size, float $baseline, array $color = [150 / 255, 103 / 255, 5 / 255]): void
    {
        $width = $canvas->get_text_width($line, $font, $size);
        $canvas->text(($canvas->get_width() - $width) / 2, $baseline - $canvas->get_font_height($font, $size),
            $line, $font, $size, $color);
    }
}
