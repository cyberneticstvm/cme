<?php

namespace App;

enum AttendanceIntention: string
{
    case Attending = 'attending';
    case NotAttending = 'not_attending';
    case Undecided = 'undecided';
    case AwaitingResponse = 'awaiting_response';

    public function label(): string
    {
        return match ($this) {
            self::Attending => 'Plans to attend',
            self::NotAttending => 'Not attending',
            self::Undecided => 'Undecided',
            self::AwaitingResponse => 'Awaiting response',
        };
    }
}
