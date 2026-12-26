<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use App\Support\DesignedPage;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(200)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $get, $set) {
                        if (blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                        if (blank($get('seo_title'))) {
                            $set('seo_title', (string) $state);
                        }
                    }),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(200)
                    ->unique(table: 'pages', column: 'slug', ignoreRecord: true)
                    ->helperText('URL part. Auto-filled from title; keep lowercase letters, numbers, hyphens.'),
                Select::make('parent_id')
                    ->relationship('parent', 'title'),
                TextInput::make('menu_label')
                    ->maxLength(80)
                    ->helperText('Optional. Shown in nav menus instead of the full title.'),
                Toggle::make('use_designed_layout')
                    ->label('Show the designed layout on the website')
                    ->helperText('ON: the site shows the built-in designed version of this page. OFF: the site shows the content in the editor below. Editing the content turns this OFF automatically.')
                    ->visible(fn ($get) => DesignedPage::editable($get('slug')))
                    ->dehydrated(false)
                    ->live()
                    ->columnSpanFull(),
                Section::make('Contact Us page content')
                    ->description('Edit the command boxes, the three topic tabs and the book-support links shown on the Contact Us page. Save to publish.')
                    ->visible(fn ($get) => $get('slug') === 'contact-us')
                    ->statePath('contact')
                    ->dehydrated(false)
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('commands')
                            ->label('Command boxes')
                            ->itemLabel(fn (array $state) => $state['name'] ?? null)
                            ->collapsible()
                            ->reorderable()
                            ->addActionLabel('Add command box')
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')->label('Heading (e.g. Western Command)')->required()->maxLength(80),
                                TextInput::make('city')->label('City')->maxLength(80),
                                TextInput::make('address')->label('Address')->maxLength(250)->columnSpanFull(),
                                Repeater::make('phones')
                                    ->label('Phone numbers')
                                    ->simple(TextInput::make('number')->maxLength(30))
                                    ->addActionLabel('Add phone'),
                                TextInput::make('email')->label('Email (optional)')->email()->maxLength(120),
                            ]),
                        Textarea::make('topic_recruit')->label('Tab text: Recruitment & eligibility')->rows(3)->maxLength(600),
                        Textarea::make('topic_exams')->label('Tab text: Exams & interviews')->rows(3)->maxLength(600),
                        Textarea::make('topic_service')->label('Tab text: Joining & service')->rows(3)->maxLength(600),
                        TextInput::make('support_heading')->label('Support box heading')->maxLength(120),
                        Textarea::make('support_text')->label('Support box text')->rows(2)->maxLength(400),
                        TextInput::make('support_email')->label('Support email')->email()->maxLength(120),
                        TextInput::make('support_whatsapp')->label('WhatsApp number')->maxLength(20),
                    ]),
                RichEditor::make('body')
                    ->hidden(fn ($get) => $get('slug') === 'contact-us')
                    ->required(fn ($get) => !$get('use_designed_layout') && $get('slug') !== 'contact-us')
                    ->columnSpanFull()
                    ->toolbarButtons([
                        'bold', 'italic', 'underline', 'strike', 'textColor', 'highlight', 'link',
                        'bulletList', 'orderedList', 'h2', 'h3', 'blockquote',
                        'attachFiles', 'undo', 'redo',
                    ])
                    ->textColors([
                        'red'    => TextColor::make('Red', '#c0261b'),
                        'green'  => TextColor::make('Army green', '#3f6b1f'),
                        'blue'   => TextColor::make('Blue', '#1d4f9c'),
                        'orange' => TextColor::make('Orange', '#c85a00'),
                        'maroon' => TextColor::make('Maroon', '#7a1f2b'),
                        'brass'  => TextColor::make('Brass', '#9a7b22'),
                    ])
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('page-attachments')
                    ->fileAttachmentsVisibility('public')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $get, $set) {
                        if (DesignedPage::editable($get('slug'))) {
                            $set('use_designed_layout', false);
                        }
                        if (blank($get('seo_description'))) {
                            $plain = trim(preg_replace('/\s+/', ' ', strip_tags((string) $state)));
                            $set('seo_description', Str::limit($plain, 155, ''));
                        }
                    }),
                TextInput::make('seo_title')
                    ->maxLength(70)
                    ->helperText('Auto-filled from title. Max 70 chars for Google.'),
                TextInput::make('seo_description')
                    ->maxLength(160)
                    ->helperText('Auto-filled from the body. Max 160 chars; shown under the title in Google results.'),
                Select::make('pdf_id')
                    ->label('Attached PDF (optional)')
                    ->relationship('pdf', 'title')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Shown as a download card at the top of the page body. Upload a PDF in PDFs first.'),
                Select::make('status')
                    ->options([
                        'published' => 'Published',
                        'draft'     => 'Draft (hidden)',
                        'withdrawn' => 'Withdrawn (hidden)',
                    ])
                    ->required()
                    ->default('published')
                    ->native(false),
                DateTimePicker::make('published_at'),
                Select::make('author_id')
                    ->relationship('author', 'name'),
            ]);
    }
}
