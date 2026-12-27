<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use App\Filament\Resources\Books\BookResource;
use Filament\Resources\Pages\ListRecords;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('home_page')
                ->label('Edit homepage')
                ->icon('heroicon-o-home')
                ->color('primary')
                ->url(fn () => route('admin.home.visual')),
            // The book page (/books/…) is edited under Books, not here.
            Action::make('book_page')
                ->label('Edit book page')
                ->icon('heroicon-o-book-open')
                ->color('gray')
                ->url(fn () => ($b = \App\Models\Book::query()->orderBy('id')->first())
                    ? BookResource::getUrl('edit', ['record' => $b])
                    : BookResource::getUrl('index')),
            CreateAction::make()->label('Add page'),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Click Edit to change a page. View opens it on the website.';
    }
}
