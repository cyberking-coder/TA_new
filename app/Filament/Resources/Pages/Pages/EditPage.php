<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Filament\Support\NewBadgeActions;
use App\Support\ContactPage;
use App\Support\DesignedPage;
use App\Support\VisualPage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit_on_page')
                ->label('Edit page content')
                ->icon('heroicon-o-pencil-square')
                ->color('primary')
                ->visible(fn () => PageForm::usesOnPageEditor($this->record))
                ->url(fn () => route('admin.pages.visual', $this->record->id)),
            Action::make('view_live')
                ->label('View')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn () => url('/pages/'.$this->record->slug))
                ->openUrlInNewTab(),
            Action::make('restore_design')
                ->label('Use designed page again')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('gray')
                ->visible(fn () => VisualPage::canEdit($this->record->slug) && ! DesignedPage::usesDesign($this->record))
                ->requiresConfirmation()
                ->modalDescription('The website will show the designed version of this page again (the text in the content box is kept but not shown).')
                ->action(function () {
                    $this->record->update(['content_source' => 'designed']);
                    $this->redirect(PageResource::getUrl('edit', ['record' => $this->record]));
                }),
            NewBadgeActions::mark(),
            NewBadgeActions::unmark(),
            DeleteAction::make()->visible(fn () => ! DesignedPage::exists($this->record->slug)),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record->slug === 'contact-us') {
            $data['contact'] = ContactPage::toForm();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record->slug === 'contact-us') {
            ContactPage::saveFromForm((array) ($this->data['contact'] ?? []), auth()->id());
            $data['body'] = $this->record->body;
        }
        if (PageForm::usesOnPageEditor($this->record)) {
            $data['body'] = $this->record->body;
        }
        if (DesignedPage::exists($this->record->slug)) {
            $data['slug'] = $this->record->slug;
        }
        if (($data['status'] ?? null) === 'published' && ! $this->record->published_at) {
            $data['published_at'] = now();
        }

        return $data;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Saved — live on the website';
    }
}
