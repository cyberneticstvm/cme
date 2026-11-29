<?php

namespace App;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class ManualCheckInDeadline
{
    public const string CLOSED_MESSAGE = 'Manual check-in is closed after the programme date.';

    public static function isOpen(?CarbonInterface $at = null): bool
    {
        return ($at ?? now())->lt(CarbonImmutable::parse('2026-12-06', 'Asia/Kolkata')->addDay());
    }
}
