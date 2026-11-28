<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EstadoOpinion: string implements HasColor, HasLabel
{
    case Nueva = 'nueva';
    case Leida = 'leida';
    case Gestionada = 'gestionada';

    public function getLabel(): string
    {
        return match ($this) {
            self::Nueva => 'Nueva',
            self::Leida => 'Leída',
            self::Gestionada => 'Gestionada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Nueva => 'info',
            self::Leida => 'gray',
            self::Gestionada => 'success',
        };
    }
}
