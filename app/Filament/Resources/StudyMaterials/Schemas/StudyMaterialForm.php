<?php

namespace App\Filament\Resources\StudyMaterials\Schemas;

use App\Models\StudyMaterial;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class StudyMaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(200)
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->rows(3)
                    ->placeholder('Optional. A line or two that explains what this material covers.')
                    ->columnSpanFull(),

                Select::make('pdf_id')
                    ->relationship('pdf', 'title')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->label('PDF file')
                    ->helperText('Pick the file from the PDFs library.'),

                Select::make('book_edition_id')
                    ->relationship('bookEdition', 'id')
                    ->searchable()
                    ->preload()
                    ->label('Book edition (optional)')
                    ->helperText('Leave empty to open for every signed-in buyer. Pick a book edition to limit access to buyers of that book.'),

                Toggle::make('status')
                    ->label('Published')
                    ->helperText('On = live on /study. Off = draft (hidden from buyers).')
                    ->inline(false)
                    ->default(false)
                    ->columnSpanFull()
                    ->dehydrateStateUsing(fn ($state) =>
                        $state ? StudyMaterial::STATUS_PUBLISHED : StudyMaterial::STATUS_DRAFT
                    )
                    ->afterStateHydrated(fn (Toggle $component, $state) =>
                        $component->state($state === StudyMaterial::STATUS_PUBLISHED)
                    ),
            ])
            ->columns(2);
    }
}
