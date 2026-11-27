<?php

namespace App;

use Carbon\CarbonImmutable;

final class RegistrationDeadline
{
    public const string CLOSED_MESSAGE = 'Registration for VISION X 2026 is closed.';

    private const string TIMEZONE = 'Asia/Kolkata';

    public static function at(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-30 23:59:59', self::TIMEZONE);
    }

    public static function isOpen(): bool
    {
        return now(self::TIMEZONE)->lt(self::at()->addSecond());
    }
}
