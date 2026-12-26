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
                ->default(fn () => array_key_exists((string) request()->query('category'), Pdf::categoryOptions()) ? request()->query('category') : Pdf::CATEGORY_GENERAL)
                ->options(Pdf::categoryOptions())
                ->helperText('Controls which public page this PDF appears on.'),

            Select::make('_show_on_pages')
                ->label('Also show on these pages (optional)')
                ->multiple()
                ->searchable()
                ->options(fn () => \App\Models\Page::query()->orderBy('title')->pluck('title', 'id')->all())
                ->dehydrated(false)
                ->afterStateHydrated(fn (Select $component, $record) =>
                    $component->state($record ? \App\Models\Page::where('pdf_id', $record->id)->pluck('id')->all() : [])
                )
                ->helperText('The PDF appears as a download card at the top of each chosen page (e.g. Syllabus, Medical Examination, SSB, TA Policies).')
                ->columnSpanFull(),

            Select::make('_show_on_notices')
                ->label('Attach to these notices (optional)')
                ->multiple()
                ->searchable()
                ->options(fn () => \App\Models\Notice::query()->latest('published_on')->limit(300)->pluck('title', 'id')->all())
                ->dehydrated(false)
                ->afterStateHydrated(fn (Select $component, $record) =>
                    $component->state($record ? \App\Models\Notice::where('pdf_id', $record->id)->pluck('id')->all() : [])
                )
                ->helperText('The PDF is shown as the download on each chosen notice.')
                ->columnSpanFull(),

            Select::make('disk')
                ->label('Access')
                ->required()
                ->default(fn () => request()->query('category') === Pdf::CATEGORY_STUDY_MATERIAL ? Pdf::DISK_PRIVATE : Pdf::DISK_PUBLIC)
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

    // Links this PDF to the pages/notices picked in the form; unlinks ones removed.
    public static function syncPlacements(\App\Models\Pdf $pdf, array $formState): void
    {
        foreach ([\App\Models\Page::class => '_show_on_pages', \App\Models\Notice::class => '_show_on_notices'] as $model => $key) {
            $ids = array_map('intval', (array) ($formState[$key] ?? []));
            $model::where('pdf_id', $pdf->id)->whereNotIn('id', $ids ?: [0])->update(['pdf_id' => null]);
            if ($ids) {
                $model::whereIn('id', $ids)->update(['pdf_id' => $pdf->id]);
            }
        }
        try { \Illuminate\Support\Facades\Cache::forget('home.latest_notices'); } catch (\Throwable $e) {}
    }
}
