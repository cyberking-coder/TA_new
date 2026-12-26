<?php

namespace App\Filament\Resources\StudyMaterials\Pages;

use App\Filament\Resources\StudyMaterials\StudyMaterialResource;
use App\Models\StudyMaterial;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateStudyMaterial extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = StudyMaterialResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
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

        // Auto-fill slug from title; ensure uniqueness by appending -2, -3 ...
        $base = Str::slug((string) ($data['title'] ?? 'study-material'));
        $slug = $base;
        $i = 2;
        while (StudyMaterial::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }
        $data['slug'] = $slug;

        // Published-at follows the toggle.
        $data['published_at'] = ($data['status'] ?? null) === StudyMaterial::STATUS_PUBLISHED ? now() : null;

        return $data;
    }
}
