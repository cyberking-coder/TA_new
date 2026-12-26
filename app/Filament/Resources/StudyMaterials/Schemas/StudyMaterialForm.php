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

                FileUpload::make('_pdf_upload')
                    ->label('Upload PDF')
                    ->disk('public')
                    ->directory('pdfs')
                    ->acceptedFileTypes(['application/pdf'])
                    ->rules(['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.(25 * 1024)])
                    ->maxSize(25 * 1024)
                    ->dehydrated(false)
                    ->required(fn ($get, $record) => blank($get('pdf_id')) && ! $record)
                    ->helperText(fn ($record) => $record
                        ? 'Upload a new file only if you want to replace the current PDF.'
                        : 'Drag the PDF here or click Browse (max 25 MB).')
                    ->columnSpanFull(),

                Select::make('pdf_id')
                    ->relationship('pdf', 'title', fn ($query) => $query->where('category', Pdf::CATEGORY_STUDY_MATERIAL))
                    ->searchable()
                    ->preload()
                    ->label(fn ($record) => $record ? 'Current PDF' : 'Or pick an already uploaded PDF (optional)')
                    ->columnSpanFull(),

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

    // Turns an uploaded file from the form into a study-material PDF record.
    public static function storeUpload(array $formState, string $title): ?int
    {
        $path = $formState['_pdf_upload'] ?? null;
        if (is_array($path)) {
            $path = reset($path) ?: null;
        }
        if (blank($path)) {
            return null;
        }

        return Pdf::create([
            'title'          => $title,
            'download_label' => $title,
            'path'           => $path,
            'disk'           => Pdf::DISK_PRIVATE,
            'category'       => Pdf::CATEGORY_STUDY_MATERIAL,
            'mime'           => 'application/pdf',
            'size_bytes'     => (int) (\Illuminate\Support\Facades\Storage::disk('public')->size($path) ?: 0),
            'uploaded_by'    => auth()->id(),
        ])->getKey();
    }
}
