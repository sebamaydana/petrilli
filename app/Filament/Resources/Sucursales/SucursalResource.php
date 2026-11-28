<?php

namespace App\Filament\Resources\Sucursales;

use App\Filament\Resources\Sucursales\Pages\CreateSucursal;
use App\Filament\Resources\Sucursales\Pages\EditSucursal;
use App\Filament\Resources\Sucursales\Pages\ListSucursales;
use App\Filament\Resources\Sucursales\Schemas\SucursalForm;
use App\Filament\Resources\Sucursales\Tables\SucursalesTable;
use App\Models\Sucursal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;

class SucursalResource extends Resource
{
    protected static ?string $model = Sucursal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'Sucursales';

    protected static ?string $modelLabel = 'sucursal';

    protected static ?string $pluralModelLabel = 'sucursales';

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static ?string $slug = 'sucursales';

    public static function form(Schema $schema): Schema
    {
        return SucursalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SucursalesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSucursales::route('/'),
            'create' => CreateSucursal::route('/create'),
            'edit' => EditSucursal::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function impedirBorrado(Action $action, Sucursal $record): void
    {
        if (! $record->tieneTurnosFuturosPendientesOConfirmados()) {
            return;
        }

        Notification::make()
            ->title('No se puede eliminar la sucursal')
            ->body('Tiene turnos futuros en estado pendiente o confirmado.')
            ->danger()
            ->send();

        $action->cancel();
    }

    public static function impedirBorradoMasivo(Action $action, Collection $records): void
    {
        $bloqueadas = $records->filter(
            fn (Sucursal $sucursal): bool => $sucursal->tieneTurnosFuturosPendientesOConfirmados()
        );

        if ($bloqueadas->isEmpty()) {
            return;
        }

        Notification::make()
            ->title('No se pueden eliminar algunas sucursales')
            ->body('Tienen turnos futuros en estado pendiente o confirmado: '.$bloqueadas->pluck('nombre')->join(', ').'.')
            ->danger()
            ->send();

        $action->cancel();
    }
}
