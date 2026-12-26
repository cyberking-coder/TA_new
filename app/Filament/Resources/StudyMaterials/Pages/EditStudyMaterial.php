<?php

namespace App\Filament\Resources\StudyMaterials\Pages;

use App\Filament\Resources\StudyMaterials\StudyMaterialResource;
use App\Models\StudyMaterial;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudyMaterial extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = StudyMaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($pdfId = \App\Filament\Resources\StudyMaterials\Schemas\StudyMaterialForm::storeUpload($this->data, (string) ($data['title'] ?? 'Study material'))) {
            $data['pdf_id'] = $pdfId;
        }
        if (empty($data['pdf_id'])) {
            if ($this->record?->pdf_id) {
                $data['pdf_id'] = $this->record->pdf_id;
            } else {
                throw \Illuminate\Validation\ValidationException::withMessages(['data._pdf_upload' => 'Please upload a PDF.']);
            }
        }

        // Set published_at the first time we publish; clear it when unpublished.
        $isPublished = ($data['status'] ?? null) === StudyMaterial::STATUS_PUBLISHED;
        if ($isPublished && empty($this->record->published_at)) {
            $data['published_at'] = now();
        } elseif (! $isPublished) {
            $data['published_at'] = null;
        } else {
            $data['published_at'] = $this->record->published_at;
        }

        return $data;
    }
}
