<?php

namespace App\Services;

use App\Models\Registration;
use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParticipationCertificatePdf
{
    private const float NAME_WIDTH = 440;

    private const float NAME_SIZE = 65;

    public function render(Registration $registration): string
    {
        if (! $registration->canViewCertificate()) {
            throw ValidationException::withMessages(['certificate' => 'Certificates are available for active registrations.']);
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
        $pdf->loadHtml(view('certificates.participation', ['registration' => $registration])->render(), 'UTF-8');
        $pdf->render();

        $canvas = $pdf->getCanvas();
        $name = Str::squish($registration->full_name);
        $script = resource_path('fonts/AlexBrush-Regular');
        $usesScript = array_all(mb_str_split($name), fn (string $character): bool => $canvas->font_supports_char($script, $character));
        $font = $usesScript ? $script : $pdf->getFontMetrics()->getFont('DejaVu Serif', 'italic');

        $canvas->filled_rectangle(196.5, 259.5, 454.5, 68.3, [254 / 255, 254 / 255, 254 / 255]);
        $this->drawName($canvas, $name, $font, $usesScript ? self::NAME_SIZE : 43);

        return $pdf->output();
    }

    private function drawName(Canvas $canvas, string $name, string $font, float $maximumSize): void
    {
        $size = $this->fitName($canvas, [$name], $font, $maximumSize);
        if ($size >= 29) {
            $this->drawNameLine($canvas, $name, $font, $size, 315 - (self::NAME_SIZE - $size) * 0.23);

            return;
        }

        $lines = $this->splitName($name);
        $size = $this->fitName($canvas, $lines, $font, 27);
        $lineSpacing = $size * 0.55;
        $this->drawNameLine($canvas, $lines[0], $font, $size, 304 - $lineSpacing);
        $this->drawNameLine($canvas, $lines[1], $font, $size, 304 + $lineSpacing);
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

    private function drawNameLine(Canvas $canvas, string $line, string $font, float $size, float $baseline): void
    {
        $width = $canvas->get_text_width($line, $font, $size);
        $canvas->text(($canvas->get_width() - $width) / 2, $baseline - $canvas->get_font_height($font, $size),
            $line, $font, $size, [200 / 255, 144 / 255, 4 / 255]);
    }
}
