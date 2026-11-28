<?php

namespace App\Filament\Resources\Opiniones;

use App\Enums\EstadoOpinion;
use App\Exports\OpinionesExport;
use App\Filament\Resources\Opiniones\Pages\ListOpiniones;
use App\Filament\Resources\Opiniones\Pages\ViewOpinion;
use App\Filament\Resources\Opiniones\Schemas\OpinionInfolist;
use App\Filament\Resources\Opiniones\Tables\OpinionesTable;
use App\Models\Opinion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class OpinionResource extends Resource
{
    protected static ?string $model = Opinion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Opiniones recibidas';

    protected static ?string $modelLabel = 'opinión';

    protected static ?string $pluralModelLabel = 'opiniones';

    protected static ?string $slug = 'opiniones';

    protected static UnitEnum|string|null $navigationGroup = 'Opiniones';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return OpinionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OpinionesTable::configure($table);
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
            'index' => ListOpiniones::route('/'),
            'view' => ViewOpinion::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $cantidad = static::getModel()::query()
            ->where('estado', EstadoOpinion::Nueva)
            ->count();

        return $cantidad > 0 ? (string) $cantidad : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->with([
                'sucursal',
                'calificaciones' => fn ($query) => $query->orderBy('id'),
                'gestor',
            ]);
    }

    public static function accionMarcarGestionada(): Action
    {
        return Action::make('marcarGestionada')
            ->label('Marcar como gestionada')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Opinion $record): bool => ! $record->trashed())
            ->schema([
                Textarea::make('nota_interna')
                    ->label('Nota interna')
                    ->rows(4),
            ])
            ->fillForm(fn (Opinion $record): array => [
                'nota_interna' => $record->nota_interna,
            ])
            ->action(function (Opinion $record, array $data): void {
                $record->update([
                    'estado' => EstadoOpinion::Gestionada,
                    'nota_interna' => $data['nota_interna'] ?? null,
                    'gestionada_por' => auth()->id(),
                    'gestionada_at' => now(),
                ]);

                Notification::make()
                    ->title('Opinión marcada como gestionada')
                    ->success()
                    ->send();
            });
    }

    public static function accionExportarExcel(): Action
    {
        return Action::make('exportarExcel')
            ->label('Exportar a Excel')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->action(function (HasTable $livewire): BinaryFileResponse {
                return Excel::download(
                    new OpinionesExport($livewire->getFilteredTableQuery() ?? Opinion::query()),
                    OpinionesExport::nombreArchivo(),
                );
            });
    }

    public static function accionExportarSeleccionadas(): BulkAction
    {
        return BulkAction::make('exportarSeleccionadas')
            ->label('Exportar seleccionadas')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->action(function (HasTable $livewire): BinaryFileResponse {
                return Excel::download(
                    new OpinionesExport(clone $livewire->getSelectedTableRecordsQuery()),
                    OpinionesExport::nombreArchivo(),
                );
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function textoPromedio(?float $promedio): ?string
    {
        if ($promedio === null) {
            return null;
        }

        return number_format($promedio, 1, ',', '').' ★';
    }

    public static function textoEstrellas(int $puntaje): string
    {
        $puntaje = max(0, min(5, $puntaje));

        return str_repeat('★', $puntaje).str_repeat('☆', 5 - $puntaje);
    }
}
