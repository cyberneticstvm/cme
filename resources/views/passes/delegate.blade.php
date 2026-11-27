<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>VISION X 2026 Delegate Pass</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; color: #111c3b; font-family: "DejaVu Sans", sans-serif; }
        .pass-slot, .pass-face { position: absolute; width: {{ $width }}pt; height: {{ $height }}pt; }
        .pass-face { top: 0; left: 0; }
        .pass-face-rotated { transform: rotate(180deg); transform-origin: center center; }
        .pass-artwork { position: absolute; left: {{ ($width - $artworkWidth) / 2 }}pt; top: 34.02pt; width: {{ $artworkWidth }}pt; height: 386.7pt; }
        .pass-field { position: absolute; left: 108pt; width: {{ $fieldWidth }}pt; font-weight: bold; white-space: nowrap; }
        .pass-rule { position: absolute; left: 107pt; width: {{ $fieldWidth + 1 }}pt; border-top: .5pt solid #243456; }
        .pass-qr { position: absolute; left: 207pt; top: 244pt; width: 63pt; height: 63pt; }
        .pass-qr-label { position: absolute; left: 207pt; top: 309pt; width: 63pt; font-size: 5.5pt; text-align: center; }
    </style>
</head>
<body>
    @foreach ($badges as $column => $badge)
        @foreach ($print ? [false, true] : [false] as $rotated)
            <div class="pass-slot" style="left: {{ $column * $width + ($column === 0 ? $columnShift : -$columnShift) }}pt; top: {{ $rotated ? $height : 0 }}pt">
                <div class="pass-face{{ $rotated ? ' pass-face-rotated' : '' }}">
                    <img class="pass-artwork" src="{{ $artwork }}" alt="VISION X 2026 official delegate badge artwork">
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
</body>
</html>
