<?php

namespace App;

enum Profession: string
{
    case Doctor = 'doctor';
    case Optometrist = 'optometrist';
    case Optician = 'optician';
    case Speaker = 'speaker';
    case Staff = 'staff';

    /** @return list<self> */
    public static function publicRegistrationOptions(): array
    {
        return [self::Doctor, self::Optometrist, self::Optician];
    }

    public function label(): string
    {
        return match ($this) {
            self::Doctor => 'Doctor',
            self::Optometrist => 'Optometrist',
            self::Optician => 'Optician',
            self::Speaker => 'Speaker',
            self::Staff => 'Staff',
        };
    }

    public function pluralLabel(): string
    {
        return $this === self::Staff ? $this->label() : $this->label().'s';
    }
}
