<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\DesignedPage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->weight('medium')
                    ->wrap()
                    ->searchable(['title', 'slug'])
                    ->sortable()
                    ->description(fn (Page $p) => '/pages/'.$p->slug.($p->isNew() ? '  ·  NEW' : '')),
                TextColumn::make('parent.title')
                    ->label('Parent page')
                    ->wrap()
                    ->description(fn (Page $p) => $p->parent ? '/pages/'.$p->parent->slug : null)
                    ->placeholder('—'),
                TextColumn::make('menu_label')
                    ->label('Menu name')
                    ->wrap()
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('description')
                    ->label('Description')
                    ->state(fn (Page $p) => Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(
                        $p->seo_description ?: ($p->designed_html ?: (string) $p->body)
                    )))), 150))
                    ->wrap()
                    ->color('gray')
                    ->extraAttributes(['style' => 'max-width:440px']),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'published' ? 'Publish' : 'Hidden')
                    ->color(fn ($state) => $state === 'published' ? 'success' : 'gray'),
            ])
            ->searchPlaceholder('Search page name')
            ->defaultSort('title')
            ->striped()
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(50)
            ->recordUrl(fn (Page $p) => PageResource::getUrl('edit', ['record' => $p]))
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->button()
                    ->color('info')
                    ->url(fn (Page $p) => url('/pages/'.$p->slug))
                    ->openUrlInNewTab(),
                Action::make('edit')
                    ->label('Edit')
                    ->button()
                    ->color('warning')
                    ->url(fn (Page $p) => PageResource::getUrl('edit', ['record' => $p])),
                DeleteAction::make()
                    ->button()
                    ->visible(fn (Page $p) => ! DesignedPage::exists($p->slug)),
                // The website's own built-in pages are linked from the menus and footer, so they
                // can't be deleted (that would leave broken links). They can be hidden instead.
                Action::make('builtin')
                    ->label('Built-in')
                    ->icon('heroicon-m-lock-closed')
                    ->button()
                    ->color('gray')
                    ->disabled()
                    ->tooltip('A built-in page of the website, linked from the menu or footer, so it can\'t be deleted. To take it off the website, edit it and set Status to Hide.')
                    ->visible(fn (Page $p) => DesignedPage::exists($p->slug)),
            ]);
    }
}
