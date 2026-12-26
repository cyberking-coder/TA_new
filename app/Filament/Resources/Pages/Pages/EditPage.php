<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Support\DesignedPage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_live')
                ->label('View on site')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => url('/pages/'.$this->record->slug))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $designed = DesignedPage::editable($this->record->slug) && DesignedPage::usesDesign($this->record);
        $data['use_designed_layout'] = $designed;
        if ($this->record->slug === 'contact-us') {
            $data['contact'] = \App\Support\ContactPage::toForm();
        }

        // Show the admin what visitors actually see, so edits start from the live text.
        if ($designed && ($html = DesignedPage::extract($this->record))) {
            $data['body'] = $html;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['slug'] ?? $this->record->slug) === 'contact-us') {
            \App\Support\ContactPage::saveFromForm((array) ($this->data['contact'] ?? []), auth()->id());
            $data['body'] = $this->record->body;
        }

        if (!DesignedPage::editable($data['slug'] ?? $this->record->slug)) {
            $data['content_source'] = 'editor';
            return $data;
        }

        if ($this->data['use_designed_layout'] ?? false) {
            $data['content_source'] = 'designed';
            // Untouched: keep whatever body was stored rather than the extracted preview.
            $data['body'] = $this->record->body;
        } else {
            $data['content_source'] = 'editor';
        }

        return $data;
    }
}
