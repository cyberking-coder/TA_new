<?php

namespace App\Filament\Resources\Pdfs\Pages;

use App\Filament\Resources\Pdfs\PdfResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePdf extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = PdfResource::class;

    protected function afterCreate(): void
    {
        \App\Filament\Resources\Pdfs\Schemas\PdfForm::syncPlacements($this->record, $this->data);
    }
}
