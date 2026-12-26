<?php

namespace App\Filament\Resources\Pdfs\Pages;

use App\Filament\Resources\Pdfs\PdfResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPdf extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = PdfResource::class;

    protected function afterSave(): void
    {
        \App\Filament\Resources\Pdfs\Schemas\PdfForm::syncPlacements($this->record, $this->data);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
