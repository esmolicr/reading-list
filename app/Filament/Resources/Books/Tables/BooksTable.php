<?php

namespace App\Filament\Resources\Books\Tables;

use App\Enums\BookStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_url')
                    ->label('Naslovnica')
                    ->imageHeight(64),

                TextColumn::make('title')
                    ->label('Naslov')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('author')
                    ->label('Autor')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('categories.name')
                    ->label('Kategorije')
                    ->badge(),

                TextColumn::make('rating')
                    ->label('Ocjena')
                    ->formatStateUsing(fn($state): string => str_repeat('★', (int) $state))
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('isbn')
                    ->label('ISBN')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Dodano')
                    ->dateTime('d.m.Y. H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Ažurirano')
                    ->dateTime('d.m.Y. H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(BookStatus::class),

                //padajuci izbornik s opcijama
                //make('categories') je ime filtera - promijeni se adresa
                //pa se moze kopirati i nekome poslati vec filtrirana tablica
                SelectFilter::make('categories')
                    ->label('Kategorija')
                    //categories - ime veze, tj metode categories() u modelu Book
                    //name - koji stupac iz povezane tablice prikazati u izborniku
                    //zakljucak: opcije su retci iz tablice categories, a veza ide preko book_category
                    ->relationship('categories', 'name')
                    ->multiple()
                    //sve kategorije se ucitaju odmah kad otvorim filter
                    //a ne tek kad pocnem tipkati, ima malo kategorija pa je to ok
                    ->preload(),

            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
