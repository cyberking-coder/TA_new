<?php

namespace App\Filament\Resources\StudyMaterials\Schemas;

use App\Models\Pdf;
use App\Models\StudyMaterial;
use Filament\Forms\Components\FileUpload;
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
                    ->helperText('Pick an uploaded PDF, or click + to upload a new one right here.')
                    ->createOptionForm([
                        TextInput::make('title')->label('PDF title')->required()->maxLength(200),
                        FileUpload::make('path')
                            ->label('PDF file')
                            ->required()
                            ->disk('public')
                            ->directory('pdfs')
                            ->acceptedFileTypes(['application/pdf'])
                            ->rules(['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.(25 * 1024)])
                            ->maxSize(25 * 1024),
                    ])
                    ->createOptionUsing(fn (array $data) => Pdf::create([
                        'title'          => $data['title'],
                        'download_label' => $data['title'],
                        'path'           => $data['path'],
                        'disk'           => Pdf::DISK_PRIVATE,
                        'category'       => Pdf::CATEGORY_STUDY_MATERIAL,
                        'mime'           => 'application/pdf',
                        'uploaded_by'    => auth()->id(),
                    ])->getKey()),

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
