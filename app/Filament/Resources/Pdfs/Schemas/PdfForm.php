<?php

namespace App\Filament\Resources\Pdfs\Schemas;

use App\Models\Pdf;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PdfForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->required()
                ->maxLength(200)
                ->columnSpanFull(),

            Select::make('category')
                ->label('Where to list')
                ->required()
                ->default(Pdf::CATEGORY_GENERAL)
                ->options(Pdf::categoryOptions())
                ->helperText('Controls which public page this PDF appears on.'),

            Select::make('disk')
                ->label('Access')
                ->required()
                ->default(Pdf::DISK_PUBLIC)
                ->options([
                    Pdf::DISK_PUBLIC  => 'Public — anyone can download',
                    Pdf::DISK_PRIVATE => 'Private — buyer-only (study material)',
                ])
                ->helperText('Private PDFs are served only via signed short-lived links to verified buyers.'),

            FileUpload::make('path')
                ->label('File')
                ->required()
                ->disk('public')
                ->directory('pdfs')
                ->acceptedFileTypes(['application/pdf'])
                ->rules([
                    // Validate BOTH the browser-declared MIME and the real
                    // sniffed content type. Reject anything that looks like a
                    // PDF but isn't, or is a PDF with an .html extension, etc.
                    'file',
                    'mimes:pdf',
                    'mimetypes:application/pdf',
                    'max:'.(25 * 1024),
                ])
                ->maxSize(25 * 1024)
                ->downloadable()
                ->previewable(false)
                ->columnSpanFull()
                ->afterStateUpdated(function ($state, $set) {
                    if ($state && method_exists($state, 'getSize')) {
                        $set('size_bytes', $state->getSize());
                    }
                }),

            Toggle::make('_mark_new')
                ->label('Mark as NEW')
                ->helperText('Shows the multicolour "NEW" badge on the nav + listing. Stays on until you flip this off — no auto-expiry.')
                ->inline(false)
                ->default(false)
                ->dehydrated(false)
                ->afterStateHydrated(fn (Toggle $component, $state, $record) =>
                    $component->state($record?->new_until && $record->new_until->isFuture())
                ),

            // Hidden — auto-populated.
            Hidden::make('download_label')
                ->dehydrateStateUsing(fn ($state, $get) => $state ?: $get('title')),
            // The NEW flag is now permanent until the admin flips the toggle
            // off — we store a far-future date so the "new_until > now()"
            // check in the nav badge keeps passing indefinitely.
            Hidden::make('new_until')
                ->dehydrateStateUsing(fn ($state, $get) =>
                    $get('_mark_new') ? now()->addYears(10) : null
                ),
            Hidden::make('size_bytes')->default(0),
        ])->columns(2);
    }
}
