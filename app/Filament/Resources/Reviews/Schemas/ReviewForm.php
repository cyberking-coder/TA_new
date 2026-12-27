<?php

namespace App\Filament\Resources\Reviews\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('book_id')
                    ->relationship('book', 'title')
                    ->required(),
                TextInput::make('author_name')
                    ->required(),
                Select::make('state')->label('State')
                    ->options(array_combine(\App\Models\Review::STATES, \App\Models\Review::STATES))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn ($set) => $set('district', null)),
                Select::make('district')->label('District')
                    ->options(function ($get, $state) {
                        $list = \App\Support\IndiaLocations::districts($get('state'));
                        if (filled($state) && ! in_array($state, $list, true)) {
                            $list[] = $state; // keep an older value visible
                        }

                        return array_combine($list, $list) ?: [];
                    })
                    ->searchable()
                    ->live(),
                // Free text here so staff can fix any town, listed or not.
                TextInput::make('city')->label('City / Town')->maxLength(80)
                    ->datalist(fn ($get) => \App\Support\IndiaLocations::cities($get('state'), $get('district'))),
                TextInput::make('rating')
                    ->label('Stars (optional, 1–5)')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(5),
                Textarea::make('body')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('moderation_state')
                    ->required()
                    ->default('pending'),
                TextInput::make('moderated_by')
                    ->numeric(),
                DateTimePicker::make('moderated_at'),
            ]);
    }
}
