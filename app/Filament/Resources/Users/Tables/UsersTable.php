<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Tables\Table;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;



class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                ->label('Nombre')
                ->searchable()
                ->sortable()
                ->weight('bold')
                
                ->icon(fn (User $record): string => match ($record->role) {
                    'admin' => 'heroicon-o-shield-check',
                    'reporter' => 'heroicon-o-document-chart-bar',
                    'evaluador' => 'heroicon-o-clipboard-document-check',
                    default => 'heroicon-o-user',
                })
                ->iconColor(fn (User $record): string => match ($record->role) {
                    'admin' => 'danger',
                    'reporter' => 'info',
                    'evaluador' => 'warning',
                    default => 'gray',
                }),

                TextColumn::make('email')
                    ->label('Correo Electrónico')
                    ->searchable()
                    ->copyable()
                    ->placeholder('Sin email'),

                TextColumn::make('role')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn ($state) => User::getRoles()[$state] ?? $state)
                    ->color(fn (User $record): string => match ($record->role) {
                        'admin' => 'danger',
                        'reporter' => 'info',
                        'evaluador' => 'warning',
                        default => 'gray',
                    }),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Fecha de Registro')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Última Actualización')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                ->label('Filtrar por Rol')
                ->options(User::getRoles())
                ->native(false),

                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Solo Activos')
                    ->falseLabel('Solo Inactivos'),

            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->disabled(fn (User $record): bool => $record->id === Auth::id()),
                Action::make('deactivate')
                    ->label('Desactivar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Desactivar usuario')
                    ->modalDescription('El usuario perderá acceso al panel. Su cuenta y su historial se conservarán.')
                    ->modalSubmitActionLabel('Desactivar usuario')
                    ->visible(fn (User $record): bool => $record->is_active)
                    ->disabled(fn (User $record): bool => $record->id === Auth::id())
                    ->action(function (User $record): void {
                        abort_unless(Auth::user()?->role === User::ROLE_ADMIN, 403);
                        abort_if($record->id === Auth::id(), 403, 'No puedes desactivar tu propia cuenta.');

                        $record->update(['is_active' => false]);
                        Notification::make()->title('Usuario desactivado')->success()->send();
                    }),
                Action::make('activate')
                    ->label('Activar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Activar usuario')
                    ->modalDescription('El usuario volverá a tener acceso al panel.')
                    ->modalSubmitActionLabel('Activar usuario')
                    ->visible(fn (User $record): bool => ! $record->is_active)
                    ->action(function (User $record): void {
                        abort_unless(Auth::user()?->role === User::ROLE_ADMIN, 403);

                        $record->update(['is_active' => true]);
                        Notification::make()->title('Usuario activado')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }
}
