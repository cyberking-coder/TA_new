<?php

namespace App\Filament\Concerns;

// After Create or Save, go back to the section's list instead of staying on the form.
trait RedirectsToList
{
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
