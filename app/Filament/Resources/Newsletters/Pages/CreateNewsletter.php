<?php

namespace App\Filament\Resources\Newsletters\Pages;

use App\Filament\Resources\Newsletters\NewsletterResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNewsletter extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = NewsletterResource::class;
}
