<?php

namespace App\Enums;

enum BookStatus: string
{
    case WantToRead = 'want_to_read';
    case Reading = 'reading';
    case Read = 'read';

    // vraca tekst za prikaz korisniku, u bazi ostaje engl kljuc
    //na ekranu se prikazuje hrvatski
    public function label(): string
    {
        return match ($this) {
            self::WantToRead => 'Želim pročitati',
            self::Reading => 'Čitam',
            self::Read => 'Pročitano',
        };
    }
}