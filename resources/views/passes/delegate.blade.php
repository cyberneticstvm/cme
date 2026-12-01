<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>VISION X 2026 Delegate Pass</title>
    @php
        $passTopMargin = 34.02;
    @endphp
    <style>
        @page { margin: 0; }
        body { margin: 0; color: #111c3b; font-family: "DejaVu Sans", sans-serif; }
        .pass-sheet { position: relative; }
        .pass-sheet-next { page-break-before: always; }
        .pass-slot, .pass-face { position: absolute; width: {{ $width }}pt; height: {{ $height }}pt; }
        .pass-face { top: 0; left: 0; }
        .pass-face-rotated { transform: rotate(180deg); transform-origin: center center; }
        .pass-artwork { position: absolute; left: {{ ($width - $artworkWidth) / 2 }}pt; top: {{ $passTopMargin }}pt; width: {{ $artworkWidth }}pt; height: 386.7pt; }
        .pass-role { position: absolute; left: 0; top: 186pt; width: 100%; color: #fff; font-size: 30pt; font-weight: bold; text-align: center; }
        .pass-field { position: absolute; left: 108pt; width: {{ $fieldWidth }}pt; font-weight: bold; white-space: nowrap; }
        .pass-rule { position: absolute; left: 107pt; width: {{ $fieldWidth + 1 }}pt; border-top: .5pt solid #243456; }
        .pass-qr { position: absolute; left: 207pt; top: 244pt; width: 63pt; height: 63pt; }
        .pass-qr-label { position: absolute; left: 207pt; top: 309pt; width: 63pt; font-size: 5.5pt; text-align: center; }
        @if ($print)
            @php
                $sideMarginPoints = 7 * 72 / 25.4;
                $passWidthScale = ($width - 2 * $sideMarginPoints) / $artworkWidth;
                $cutGuideWidth = 0.6;
                $foldGuideWidth = 0.4;
            @endphp
            .pass-slot { transform: scaleX({{ $passWidthScale }}); transform-origin: center center; }
            .pass-qr { transform: scaleX({{ 1 / $passWidthScale }}); transform-origin: center center; }
            .pass-cut-guide, .pass-fold-guide { position: absolute; }
            .pass-cut-guide {
                left: {{ $width - $cutGuideWidth / 2 }}pt;
                top: {{ $passTopMargin - $cutGuideWidth / 2 }}pt;
                width: 0;
                height: {{ 2 * ($height - $passTopMargin) }}pt;
                border-left: {{ $cutGuideWidth }}pt dotted #b8b8b8;
            }
            .pass-fold-guide {
                left: 0;
                top: {{ $height - $foldGuideWidth / 2 }}pt;
                width: {{ 2 * $width - $foldGuideWidth }}pt;
                height: 0;
                border-top: {{ $foldGuideWidth }}pt dotted #b8b8b8;
            }
        @endif
    </style>
</head>
<body>
    @foreach ($print ? array_chunk($badges, 2) : [$badges] as $sheet)
        <div class="pass-sheet{{ $loop->first ? '' : ' pass-sheet-next' }}">
            @foreach ($sheet as $column => $badge)
                @foreach ($print ? [false, true] : [false] as $rotated)
                    <div class="pass-slot" style="left: {{ $column * $width }}pt; top: {{ $rotated ? $height : 0 }}pt">
                        <div class="pass-face{{ $rotated ? ' pass-face-rotated' : '' }}">
                            <img class="pass-artwork" src="{{ $badge['artwork'] }}" alt="VISION X 2026 official badge artwork">
                            @if ($badge['role'] !== null)
                                <div class="pass-role">{{ $badge['role'] }}</div>
                            @endif
                            @foreach ($badge['fields'] as $field)
                                @php($bottom = [254.3, 272.8, 290.7, 309.2][$loop->index])
                                <div class="pass-rule" style="top: {{ $bottom }}pt"></div>
                                <div class="pass-field" style="top: {{ $bottom - (count($field['lines']) > 1 ? 3.2 : 1.6) - count($field['lines']) * $field['lineHeight'] }}pt; font-size: {{ $field['size'] }}pt; line-height: {{ $field['lineHeight'] }}pt">
                                    @foreach ($field['lines'] as $line)
                                        <div>{{ $line }}</div>
                                    @endforeach
                                </div>
                            @endforeach
                            <img class="pass-qr" src="{{ $badge['qr'] }}" alt="Delegate check-in QR code">
                            <div class="pass-qr-label">SCAN AT ENTRY</div>
                        </div>
                    </div>
                @endforeach
            @endforeach
            @if ($print)
                <div class="pass-cut-guide" aria-hidden="true"></div>
                <div class="pass-fold-guide" aria-hidden="true"></div>
            @endif
        </div>
    @endforeach
</body>
</html>
