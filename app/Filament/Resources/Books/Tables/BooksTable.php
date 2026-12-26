<?php

namespace App\Filament\Resources\Books\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('author')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Price')
                    ->state(fn (\App\Models\Book $b) => $b->defaultEdition()?->priceInrFormatted() ?? '—'),
                TextColumn::make('stock')
                    ->label('Stock')
                    ->state(fn (\App\Models\Book $b) => \Illuminate\Support\Str::before(\App\Support\BookEditionForm::STOCK[$b->defaultEdition()?->stock_state ?? ''] ?? '—', ' —')),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'published' ? 'Publish' : 'Hidden')
                    ->color(fn ($state) => $state === 'published' ? 'success' : 'gray'),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
