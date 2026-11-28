<?php

namespace App\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum Satisfaccion: int implements HasColor, HasIcon, HasLabel
{
    case Negativa = 1;
    case Regular = 2;
    case Positiva = 3;

    public function getLabel(): string
    {
        return match ($this) {
            self::Negativa => 'Negativa',
            self::Regular => 'Regular',
            self::Positiva => 'Positiva',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Negativa => 'danger',
            self::Regular => 'warning',
            self::Positiva => 'success',
        };
    }

    public function getIcon(): string|BackedEnum|null
    {
        return match ($this) {
            self::Negativa => Heroicon::OutlinedFaceFrown,
            self::Regular => Heroicon::OutlinedMinusCircle,
            self::Positiva => Heroicon::OutlinedFaceSmile,
        };
    }
}
