<?php

namespace App\Services;

use App\Models\Registration;
use App\ParticipantType;
use App\Profession;
use Dompdf\Dompdf;
use Dompdf\FontMetrics;
use Dompdf\Options;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DelegatePassPdf
{
    private const float BADGE_WIDTH = 297.64;

    private const float BADGE_HEIGHT = 420.945;

    private const float ARTWORK_WIDTH = 273;

    private const float FIELD_WIDTH = 94;

    private const float FIELD_HEIGHT = 16;

    public function __construct(private PassQrCode $qr) {}

    public function render(Registration $registration): string
    {
        return $this->renderDocument([$registration], print: false);
    }

    /** @param list<Registration> $registrations */
    public function renderPrintSheet(array $registrations): string
    {
        return $this->renderDocument($registrations, print: true);
    }

    /** @param list<Registration> $registrations */
    private function renderDocument(array $registrations, bool $print): string
    {
        if (! class_exists(Dompdf::class)) {
            throw ValidationException::withMessages(['registration' => 'The PDF service is not configured yet. Please contact your system administrator.']);
        }

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('chroot', public_path('images'));
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->setPaper([0, 0, self::BADGE_WIDTH * ($print ? 2 : 1), self::BADGE_HEIGHT * ($print ? 2 : 1)]);
        $metrics = $pdf->getFontMetrics();
        $badges = [];
        $artworkSources = [];

        foreach ($registrations as $registration) {
            if (! $registration->canIssuePass()) {
                throw ValidationException::withMessages(['registration' => 'Cancelled registrations cannot receive delegate passes.']);
            }

            $profession = $registration->profession;
            $role = match (true) {
                $registration->participant_type === ParticipantType::Staff, $profession === Profession::Staff => 'STAFF',
                $profession === Profession::Speaker => 'SPEAKER',
                default => null,
            };
            $artwork = $role !== null ? 'visionx-2026-staff-speaker-pass-template.png' : 'visionx-2026-delegate-pass-template.png';
            $values = [$registration->full_name, $profession->label(), $registration->organisation ?? '', $registration->reference];
            $badges[] = [
                'artwork' => $artworkSources[$artwork] ??= $this->artworkSource($artwork),
                'role' => $role,
                'fields' => array_map(fn (string $value) => $this->fitField($metrics, $value), $values),
                'qr' => $this->qr->dataUri($registration->pass_id),
            ];
        }

        $pdf->loadHtml(view('passes.delegate', [
            'badges' => $badges,
            'width' => self::BADGE_WIDTH,
            'height' => self::BADGE_HEIGHT,
            'artworkWidth' => self::ARTWORK_WIDTH,
            'fieldWidth' => self::FIELD_WIDTH,
            'print' => $print,
        ])->render(), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }

    private function artworkSource(string $filename): string
    {
        $path = public_path('images/'.$filename);
        $uri = 'file://'.$path;

        return is_readable($uri) ? $uri : 'data:image/png;base64,'.base64_encode(file_get_contents($path));
    }

    /** @return array{lines: list<string>, size: float, lineHeight: float} */
    private function fitField(FontMetrics $metrics, string $value): array
    {
        $text = Str::squish($value);
        $font = $metrics->getFont('DejaVu Sans', 'bold');

        for ($size = 9.5; ; $size -= 0.5) {
            $lines = $this->wrapField($text, $metrics, $font, $size);
            $lineHeight = $size * 1.15;
            if (count($lines) * $lineHeight <= self::FIELD_HEIGHT) {
                return ['lines' => $lines, 'size' => $size, 'lineHeight' => $lineHeight];
            }
        }
    }

    /** @return list<string> */
    private function wrapField(string $text, FontMetrics $metrics, string $font, float $size): array
    {
        $lines = [];
        while ($metrics->getTextWidth($text, $font, $size) > self::FIELD_WIDTH) {
            $length = mb_strlen($text) - 1;
            while ($metrics->getTextWidth(mb_substr($text, 0, $length), $font, $size) > self::FIELD_WIDTH) {
                $length--;
            }

            $prefix = mb_substr($text, 0, $length);
            $lastSpace = mb_strrpos($prefix, ' ');
            if ($lastSpace !== false && mb_substr($text, $length, 1) !== ' ') {
                $length = $lastSpace;
            }

            $lines[] = rtrim(mb_substr($text, 0, $length));
            $text = ltrim(mb_substr($text, $length));
        }

        return [...$lines, $text];
    }
}
