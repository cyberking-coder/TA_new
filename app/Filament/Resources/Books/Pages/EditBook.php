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
        // Price/edition and the book PDF are saved in their own steps, so a problem in one
        // (e.g. file storage) no longer throws away the rest of the changes.
        $this->step('price and edition', fn () => \App\Support\BookEditionForm::save($this->record, $this->data));
        $this->step('book PDF', fn () => \App\Support\BookPdf::sync($this->record->fresh(), $this->data['_pdf_upload'] ?? null));
    }

    private function step(string $what, callable $fn): void
    {
        try {
            \Illuminate\Support\Facades\DB::transaction(fn () => $fn());
        } catch (\Throwable $e) {
            report($e);
            \Filament\Notifications\Notification::make()
                ->warning()
                ->title('Book saved, but the '.$what.' could not be saved')
                ->body(self::reason($e))
                ->persistent()
                ->send();
        }
    }

    /**
     * Instead of the general "Error while loading page", say what went wrong,
     * so it can be fixed (the full details also go to storage/logs/laravel.log).
     */
    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        try {
            parent::save($shouldRedirect, $shouldSendSavedNotification);
        } catch (\Illuminate\Validation\ValidationException | \Filament\Support\Exceptions\Halt $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            \Filament\Notifications\Notification::make()
                ->danger()
                ->title('The book could not be saved')
                ->body(self::reason($e))
                ->persistent()
                ->send();
        }
    }

    private static function reason(\Throwable $e): string
    {
        return class_basename($e).': '.\Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $e->getMessage()), 400);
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
