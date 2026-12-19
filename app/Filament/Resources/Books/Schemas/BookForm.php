<?php

namespace App\Filament\Resources\Books\Schemas;

use App\Enums\BookStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Osnovni podaci')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Naslov')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('author')
                            ->label('Autor')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('isbn')
                            ->label('ISBN')
                            ->regex('/^(\d{9}[\dX]|\d{13})$/')
                            ->unique(ignoreRecord: true)
                            ->helperText('10 ili 13 znakova, bez crtica.'),

                        Select::make('categories')
                            ->label('Kategorije')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable(),
                    ]),

                Section::make('Čitanje')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(BookStatus::class)
                            ->default(BookStatus::WantToRead)
                            ->required(),

                        TextInput::make('rating')
                            ->label('Ocjena')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(5)
                            ->helperText('Od 1 do 5, može ostati prazno.'),

                        Textarea::make('notes')
                            ->label('Bilješke')
                            ->rows(4)
                            ->maxLength(5000)
                            ->columnSpanFull(),
                    ]),

                Section::make('Naslovnica')
                    ->schema([
                        TextInput::make('cover_url')
                            ->label('URL naslovnice')
                            ->url()
                            ->maxLength(255),
                    ]),
            ]);
    }
}
