<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Support\DesignedPage;
use App\Support\VisualPage;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PageForm
{
    // Designed pages are edited on the page itself; others use the content box.
    public static function usesOnPageEditor($record): bool
    {
        return $record && VisualPage::canEdit($record->slug) && DesignedPage::usesDesign($record);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('Page title')
                            ->required()
                            ->maxLength(200)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, $get, $set, $record) {
                                if (! $record && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('menu_label')
                            ->label('Menu name')
                            ->maxLength(80)
                            ->placeholder('Same as title'),
                        Select::make('parent_id')
                            ->label('Parent page')
                            ->relationship('parent', 'title', fn ($query, $record) => $record ? $query->whereKeyNot($record->getKey()) : $query)
                            ->searchable()
                            ->preload()
                            ->placeholder('None')
                            ->getOptionLabelFromRecordUsing(fn (\App\Models\Page $p) => $p->title.'  —  /pages/'.$p->slug)
                            ->rule(fn ($record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                                // No page may sit under itself or under one of its own sub-pages.
                                for ($p = \App\Models\Page::find($value), $i = 0; $record && $p && $i < 10; $p = $p->parent, $i++) {
                                    if ($p->is($record)) {
                                        $fail('A page cannot be placed under itself.');
                                        return;
                                    }
                                }
                            })
                            ->helperText('The page appears in the website menu right under this page. Leave empty = not in the menu (link to it yourself).'),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'published' => 'Publish (visible on website)',
                                'draft'     => 'Hide (not visible)',
                            ])
                            ->required()
                            ->default('published')
                            ->native(false),
                    ]),

                Html::make(fn ($record) => new HtmlString(
                    '<div style="border:1px solid #d9d2b8;background:#fbf8ee;border-radius:10px;padding:18px 20px;display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between">'
                    .'<div style="max-width:640px"><strong style="font-size:15px">Page content</strong><br>'
                    .'<span style="color:#555">Click the button, the real page opens. Click any text or box and type. Then press <b>Save changes</b> at the bottom.</span></div>'
                    .'<a href="'.e(route('admin.pages.visual', $record->id)).'" style="background:#4b5320;color:#fff;font-weight:600;padding:11px 18px;border-radius:8px;text-decoration:none;white-space:nowrap">✎ Edit page content</a>'
                    .'</div>'
                ))
                    ->visible(fn ($record) => self::usesOnPageEditor($record))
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
                    ->label('Page content')
                    ->visible(fn ($record, $get) => $get('slug') !== 'contact-us' && ! self::usesOnPageEditor($record))
                    ->required(fn ($record, $get) => $get('slug') !== 'contact-us' && ! self::usesOnPageEditor($record))
                    ->columnSpanFull()
                    ->toolbarButtons([
                        'bold', 'italic', 'underline', 'textColor', 'highlight', 'link',
                        'h2', 'h3', 'bulletList', 'orderedList', 'blockquote',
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
                    ->fileAttachmentsVisibility('public'),

                Section::make('More options')
                    ->description('Web address, PDF download and Google text. Usually no need to change.')
                    ->collapsed()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('slug')
                            ->label('Web address')
                            ->prefix('/pages/')
                            ->required()
                            ->maxLength(200)
                            ->alphaDash()
                            ->unique(table: 'pages', column: 'slug', ignoreRecord: true)
                            ->disabled(fn ($record) => $record && DesignedPage::exists($record->slug))
                            ->dehydrated()
                            ->helperText(fn ($record) => $record && DesignedPage::exists($record->slug)
                                ? 'Fixed for designed pages.'
                                : 'Lowercase letters, numbers and hyphens.'),
                        Select::make('pdf_id')
                            ->label('PDF download on this page')
                            ->relationship('pdf', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder('None'),
                        TextInput::make('seo_title')
                            ->label('Google title')
                            ->maxLength(70)
                            ->placeholder('Same as page title'),
                        Textarea::make('seo_description')
                            ->label('Google description')
                            ->rows(2)
                            ->maxLength(160),
                    ]),
            ]);
    }
}
