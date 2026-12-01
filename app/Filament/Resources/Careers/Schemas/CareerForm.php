<?php

namespace App\Filament\Resources\Careers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CareerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de la carrera')
                ->schema([
                    TextInput::make('code')
                        ->label('Código oficial')
                        ->required()
                        ->maxLength(20)
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('department')
                        ->label('Departamento o escuela')
                        ->required()
                        ->maxLength(255),
                ])
                ->columns(2),
        ]);
    }
}
