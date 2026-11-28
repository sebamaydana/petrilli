<?php

namespace App\Filament\Resources\OpinionCriterios;

use App\Filament\Resources\OpinionCriterios\Pages\CreateOpinionCriterio;
use App\Filament\Resources\OpinionCriterios\Pages\EditOpinionCriterio;
use App\Filament\Resources\OpinionCriterios\Pages\ListOpinionCriterios;
use App\Filament\Resources\OpinionCriterios\Schemas\OpinionCriterioForm;
use App\Filament\Resources\OpinionCriterios\Tables\OpinionCriteriosTable;
use App\Models\OpinionCriterio;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class OpinionCriterioResource extends Resource
{
    protected static ?string $model = OpinionCriterio::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $navigationLabel = 'Ítems a calificar';

    protected static ?string $modelLabel = 'ítem';

    protected static ?string $pluralModelLabel = 'ítems a calificar';

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static UnitEnum|string|null $navigationGroup = 'Opiniones';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return OpinionCriterioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OpinionCriteriosTable::configure($table);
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
            'index' => ListOpinionCriterios::route('/'),
            'create' => CreateOpinionCriterio::route('/create'),
            'edit' => EditOpinionCriterio::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function impedirBorradoDefinitivo(Action $action, OpinionCriterio $record): void
    {
        if (! $record->calificaciones()->exists()) {
            return;
        }

        Notification::make()
            ->title('No se puede eliminar el ítem')
            ->body('Tiene calificaciones asociadas.')
            ->danger()
            ->send();

        $action->cancel();
    }
}
