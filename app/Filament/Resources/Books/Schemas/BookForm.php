<?php

namespace App\Filament\Resources\Books\Schemas;

use App\Support\BookEditionForm;
use App\Support\BookPdf;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use App\Models\Book;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $get, $set) =>
                        blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null
                    ),
                TextInput::make('slug')
                    ->required()
                    ->unique(table: 'books', column: 'slug', ignoreRecord: true)
                    ->helperText('URL part. Auto-filled from title; keep lowercase letters, numbers, hyphens.'),
                TextInput::make('author'),
                RichEditor::make('description')
                    ->columnSpanFull()
                    ->toolbarButtons([
                        'bold', 'italic', 'underline', 'strike', 'link',
                        'bulletList', 'orderedList', 'h2', 'h3', 'blockquote',
                        'attachFiles', 'undo', 'redo',
                    ])
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('book-attachments')
                    ->fileAttachmentsVisibility('public'),
                FileUpload::make('cover_path')
                    ->label('Cover image')
                    ->image()
                    ->disk('public')
                    ->directory('books/covers')
                    ->imagePreviewHeight('180')
                    ->maxSize(5 * 1024)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->rules([
                        'file',
                        'image',
                        'mimes:jpg,jpeg,png,webp',
                        'mimetypes:image/jpeg,image/png,image/webp',
                        'max:'.(5 * 1024),
                    ])
                    ->helperText('JPG, PNG or WebP. Portrait orientation (approx 2:3) works best. Max 5 MB.'),
                Section::make('Book page text')
                    ->description('The boxes shown on the book page on the website. Change any text, add or remove items, then save.')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Repeater::make('page_content.included')
                            ->label('"What you get" boxes')
                            ->schema([
                                TextInput::make('title')->label('Heading')->required()->maxLength(60),
                                Textarea::make('body')->label('Text')->rows(2)->maxLength(200),
                            ])
                            ->default(Book::DEFAULT_INCLUDED)
                            ->afterStateHydrated(fn ($component, $state) => $state === null ? $component->state(Book::DEFAULT_INCLUDED) : null)
                            ->itemLabel(fn (array $state) => $state['title'] ?? null)
                            ->addActionLabel('Add box')
                            ->maxItems(8)
                            ->reorderable()
                            ->collapsed()
                            ->columnSpanFull(),
                        Repeater::make('page_content.why')
                            ->label('"Why candidates choose it" points')
                            ->schema([
                                TextInput::make('title')->label('Heading')->required()->maxLength(80),
                                Textarea::make('body')->label('Text')->rows(2)->maxLength(240),
                            ])
                            ->default(Book::DEFAULT_WHY)
                            ->afterStateHydrated(fn ($component, $state) => $state === null ? $component->state(Book::DEFAULT_WHY) : null)
                            ->itemLabel(fn (array $state) => $state['title'] ?? null)
                            ->addActionLabel('Add point')
                            ->maxItems(10)
                            ->reorderable()
                            ->collapsed()
                            ->columnSpanFull(),
                        TextInput::make('page_content.format')->label('Format')->placeholder('Paperback')->maxLength(40),
                        TextInput::make('page_content.language')->label('Language')->placeholder('English')->maxLength(40),
                    ]),
                Section::make('Price & edition')
                    ->description('What buyers pay at checkout and see on the book page.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('_price')
                            ->label('Price')
                            ->prefix('₹')
                            ->required()
                            ->regex('/^\d{1,7}(\.\d{1,2})?$/')
                            ->validationMessages(['regex' => 'Enter the price in rupees, e.g. 1499 or 1499.50'])
                            ->placeholder('1499')
                            ->dehydrated(false)
                            ->helperText('In rupees, per copy.'),
                        TextInput::make('_shipping')
                            ->label('Shipping charge')
                            ->prefix('₹')
                            ->default('0')
                            ->regex('/^\d{1,6}(\.\d{1,2})?$/')
                            ->validationMessages(['regex' => 'Enter the shipping charge in rupees, e.g. 0, 50 or 79.50'])
                            ->dehydrated(false)
                            ->helperText('Added once per order at checkout. 0 = free shipping.'),
                        TextInput::make('_edition_name')
                            ->label('Edition')
                            ->placeholder((string) now()->year)
                            ->maxLength(60)
                            ->dehydrated(false),
                        Select::make('_stock_state')
                            ->label('Stock')
                            ->options(BookEditionForm::STOCK)
                            ->default('in_stock')
                            ->required()
                            ->native(false)
                            ->dehydrated(false),
                        Textarea::make('_delivery_blurb')
                            ->label('Delivery note (optional)')
                            ->rows(2)
                            ->maxLength(500)
                            ->placeholder('e.g. Dispatched within 2–4 working days by India Post / courier.')
                            ->dehydrated(false),
                    ]),
                Section::make('Book PDF')
                    ->description('Upload the book as a PDF (optional) and choose who can download it.')
                    ->columnSpanFull()
                    ->schema([
                        Html::make(fn ($record) => $record?->pdf
                            ? new HtmlString('<p style="margin:0">Current file: <strong>'.e($record->pdf->title).'</strong> ('.e($record->pdf->sizeLabel()).') &nbsp; <a href="'.e(route('admin.pdfs.view', $record->pdf->id)).'" target="_blank" rel="noopener" style="font-weight:600;color:#059669;text-decoration:underline">Open PDF ↗</a><br><span style="color:#666">'.e($record->pdf_access === BookPdf::ACCESS_PUBLIC ? 'Anyone can download it from the book page ("Read free sample").' : 'Buyers download it from Study Material after their order is paid. It is also listed under Study Material → View Study Material.').'</span><br>Upload a new file below only to replace it.</p>')
                            : new HtmlString('<p style="margin:0;color:#666">No PDF uploaded yet.</p>')),
                        FileUpload::make('_pdf_upload')
                            ->label(fn ($record) => $record?->pdf ? 'Replace PDF' : 'Upload PDF')
                            ->disk('public')
                            ->directory('pdfs')
                            ->acceptedFileTypes(['application/pdf'])
                            ->rules(['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.(100 * 1024)])
                            ->maxSize(100 * 1024)
                            ->dehydrated(false)
                            ->helperText('PDF only, up to 100 MB.'),
                        Radio::make('pdf_access')
                            ->label('Who can download it?')
                            ->options([
                                BookPdf::ACCESS_BUYERS => 'Only people who bought this book — it appears in their Study Material',
                                BookPdf::ACCESS_PUBLIC => 'Everyone — free sample, "Read free sample (PDF)" button on the book page',
                            ])
                            ->default(BookPdf::ACCESS_BUYERS)
                            ->required(),
                    ]),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'published' => 'Publish (visible on website)',
                        'draft'     => 'Hide (not visible)',
                    ])
                    ->required()
                    ->default('published')
                    ->native(false),
            ]);
    }
}
