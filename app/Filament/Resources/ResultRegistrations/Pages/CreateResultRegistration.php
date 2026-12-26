<?php

namespace App\Filament\Resources\ResultRegistrations\Pages;

use App\Filament\Resources\ResultRegistrations\ResultRegistrationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateResultRegistration extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = ResultRegistrationResource::class;
}
