<?php

namespace App;

enum ParticipantType: string
{
    case Delegate = 'delegate';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Delegate => 'Delegate',
            self::Staff => 'Staff',
        };
    }
}
