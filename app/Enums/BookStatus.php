<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BookStatus: string implements HasLabel, HasColor
{
    case WantToRead = 'want_to_read';
    case Reading = 'reading';
    case Read = 'read';

    // vraca tekst za prikaz korisniku, u bazi ostaje engl kljuc
    // na ekranu se prikazuje hrvatski
    public function getLabel(): string
    {
        return match ($this) {
            self::WantToRead => 'Želim pročitati',
            self::Reading => 'Čitam',
            self::Read => 'Pročitano',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::WantToRead => 'gray',
            self::Reading => 'warning',
            self::Read => 'success',
        };
    }
}
