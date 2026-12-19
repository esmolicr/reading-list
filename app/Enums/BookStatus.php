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

    //tailwind klase za status na javnoj stranici (iste boje kao u Filamentu)
    public function badgeClasses(): string
    {
        return match ($this) {
            self::WantToRead => 'bg-stone-100 text-stone-700',
            self::Reading => 'bg-amber-100 text-amber-800',
            self::Read => 'bg-green-100 text-green-800',
        };
    }
}
