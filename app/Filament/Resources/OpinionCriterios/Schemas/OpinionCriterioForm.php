<?php

namespace App\Filament\Resources\OpinionCriterios\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class OpinionCriterioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(150)
                    ->unique(modifyRuleUsing: fn (Unique $rule): Unique => $rule->whereNull('deleted_at'))
                    ->validationMessages([
                        'unique' => 'Ya existe un ítem con ese nombre.',
                    ]),
                TextInput::make('descripcion')
                    ->label('Descripción')
                    ->maxLength(255)
                    ->helperText('Texto opcional que ve el paciente debajo del ítem'),
                Toggle::make('activo')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}
