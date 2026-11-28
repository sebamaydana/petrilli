<?php

namespace App\Filament\Resources\Opiniones\Tables;

use App\Enums\EstadoOpinion;
use App\Enums\Satisfaccion;
use App\Filament\Resources\Opiniones\OpinionResource;
use App\Models\Opinion;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Enumerable;

class OpinionesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('sucursal.nombre')
                    ->label('Sucursal'),
                TextColumn::make('satisfaccion')
                    ->label('Satisfacción')
                    ->badge(),
                TextColumn::make('promedio_estrellas')
                    ->label('Promedio')
                    ->formatStateUsing(fn ($state): ?string => OpinionResource::textoPromedio(
                        $state === null || $state === '' ? null : (float) $state
                    ))
                    ->placeholder('—'),
                TextColumn::make('nombre_completo')
                    ->label('Nombre')
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
                    ->placeholder('Anónimo'),
                TextColumn::make('telefono')
                    ->label('Teléfono')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('correo')
                    ->label('Correo')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('resena')
                    ->label('Reseña')
                    ->limit(50)
                    ->tooltip(fn (Opinion $record): ?string => filled($record->resena) ? $record->resena : null),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (Opinion $record): ?string => $record->estado === EstadoOpinion::Nueva ? 'font-bold' : null)
            ->filters([
                SelectFilter::make('sucursal_id')
                    ->label('Sucursal')
                    ->relationship('sucursal', 'nombre'),
                SelectFilter::make('satisfaccion')
                    ->label('Satisfacción')
                    ->options(Satisfaccion::class)
                    ->multiple(),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(EstadoOpinion::class),
                Filter::make('created_at')
                    ->label('Fecha')
                    ->schema([
                        DatePicker::make('desde')
                            ->label('Desde'),
                        DatePicker::make('hasta')
                            ->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['desde'] ?? null,
                                fn (Builder $query, string $fecha): Builder => $query->whereDate('created_at', '>=', $fecha),
                            )
                            ->when(
                                $data['hasta'] ?? null,
                                fn (Builder $query, string $fecha): Builder => $query->whereDate('created_at', '<=', $fecha),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicadores = [];

                        if (filled($data['desde'] ?? null)) {
                            $indicadores[] = Indicator::make('Desde '.Carbon::parse($data['desde'])->format('d/m/Y'));
                        }

                        if (filled($data['hasta'] ?? null)) {
                            $indicadores[] = Indicator::make('Hasta '.Carbon::parse($data['hasta'])->format('d/m/Y'));
                        }

                        return $indicadores;
                    }),
                TernaryFilter::make('con_resena')
                    ->label('Con reseña')
                    ->queries(
                        true: fn (Builder $query): Builder => $query
                            ->whereNotNull('resena')
                            ->where('resena', '!=', ''),
                        false: fn (Builder $query): Builder => $query->where(function (Builder $query): void {
                            $query->whereNull('resena')->orWhere('resena', '');
                        }),
                    ),
                TernaryFilter::make('con_contacto')
                    ->label('Con datos de contacto')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where(function (Builder $query): void {
                            $query->where(function (Builder $query): void {
                                $query->whereNotNull('telefono')->where('telefono', '!=', '');
                            })->orWhere(function (Builder $query): void {
                                $query->whereNotNull('correo')->where('correo', '!=', '');
                            });
                        }),
                        false: fn (Builder $query): Builder => $query->where(function (Builder $query): void {
                            $query->where(function (Builder $query): void {
                                $query->whereNull('telefono')->orWhere('telefono', '');
                            })->where(function (Builder $query): void {
                                $query->whereNull('correo')->orWhere('correo', '');
                            });
                        }),
                    ),
                TrashedFilter::make(),
            ])
            ->headerActions([
                OpinionResource::accionExportarExcel(),
            ])
            ->recordActions([
                ViewAction::make(),
                OpinionResource::accionMarcarGestionada(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('marcarLeidas')
                        ->label('Marcar como leídas')
                        ->icon(Heroicon::OutlinedEye)
                        ->action(function (Enumerable $records): void {
                            $actualizadas = $records
                                ->filter(fn (Opinion $record): bool => $record->estado === EstadoOpinion::Nueva);

                            $actualizadas->each(fn (Opinion $record) => $record->update([
                                'estado' => EstadoOpinion::Leida,
                            ]));

                            if ($actualizadas->isEmpty()) {
                                return;
                            }

                            Notification::make()
                                ->title('Opiniones marcadas como leídas')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    OpinionResource::accionExportarSeleccionadas(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
