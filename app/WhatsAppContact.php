<?php

namespace App;

final class WhatsAppContact
{
    public static function number(): ?string
    {
        $number = preg_replace('/[\s()+.\-]/', '', (string) config('services.whatsapp.number'));

        return preg_match('/^[1-9][0-9]{6,14}$/D', $number) ? $number : null;
    }

    public static function url(string $number): string
    {
        return 'https://wa.me/'.$number.'?text='.rawurlencode((string) config('services.whatsapp.message'));
    }
}
