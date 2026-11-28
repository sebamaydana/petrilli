<?php

namespace App\Filament\Resources\Sucursales\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SucursalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                TextInput::make('direccion')
                    ->label('Dirección')
                    ->maxLength(255),
                TextInput::make('telefono')
                    ->label('Teléfono')
                    ->maxLength(50),
                TextInput::make('correo')
                    ->label('Correo')
                    ->email()
                    ->maxLength(255),
                ColorPicker::make('color')
                    ->label('Color'),
                Toggle::make('activo')
                    ->label('Activo')
                    ->default(true),
                TextInput::make('orden')
                    ->label('Orden')
                    ->numeric()
                    ->minValue(0)
                    ->default(0),
            ]);
    }
}
