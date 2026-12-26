<?php

namespace App\Filament\Resources\Books\Pages;

use App\Filament\Resources\Books\BookResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBook extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = BookResource::class;

    protected function afterCreate(): void
    {
        \App\Support\BookEditionForm::save($this->record, $this->data);
        \App\Support\BookPdf::sync($this->record->fresh(), $this->data['_pdf_upload'] ?? null);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['status'] ?? null) === 'published') {
            $data['published_at'] = now();
        }

        return $data;
    }
}
