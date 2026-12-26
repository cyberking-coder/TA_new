<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = PageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['content_source'] = 'editor';
        $data['author_id'] = auth()->id();
        if (($data['status'] ?? null) === 'published') {
            $data['published_at'] = now();
        }

        return $data;
    }

    public function getTitle(): string
    {
        return 'Add page';
    }
}
