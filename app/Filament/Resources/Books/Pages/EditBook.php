<?php

namespace App\Filament\Resources\Books\Pages;

use App\Filament\Resources\Books\BookResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBook extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = BookResource::class;

    protected function afterSave(): void
    {
        \App\Support\BookEditionForm::save($this->record, $this->data);
        \App\Support\BookPdf::sync($this->record->fresh(), $this->data['_pdf_upload'] ?? null);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $data + \App\Support\BookEditionForm::fill($this->record);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === 'published' && ! $this->record->published_at) {
            $data['published_at'] = now();
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('edit_on_page')
                ->label('Edit page content')
                ->icon('heroicon-o-pencil-square')
                ->url(fn () => route('admin.books.visual', $this->record->id)),
            \Filament\Actions\Action::make('view_live')
                ->label('View')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn () => route('books.show', $this->record->slug))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
