<?php

namespace App\Filament\Resources\Careers\Tables;

use App\Models\Career;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CareersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Carrera')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('department')
                    ->label('Departamento o escuela')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->placeholder('Todas')
                    ->trueLabel('Activas')
                    ->falseLabel('Inactivas'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('deactivate')
                    ->label('Desactivar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Desactivar carrera')
                    ->modalDescription('La carrera dejará de aparecer en el registro. Los resultados históricos se conservarán.')
                    ->visible(fn (Career $record): bool => $record->is_active)
                    ->action(function (Career $record): void {
                        abort_unless(Auth::user()?->role === 'admin', 403);
                        $record->update(['is_active' => false]);
                        Notification::make()->title('Carrera desactivada')->success()->send();
                    }),
                Action::make('activate')
                    ->label('Activar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Career $record): bool => ! $record->is_active)
                    ->action(function (Career $record): void {
                        abort_unless(Auth::user()?->role === 'admin', 403);
                        $record->update(['is_active' => true]);
                        Notification::make()->title('Carrera activada')->success()->send();
                    }),
            ]);
    }
}
