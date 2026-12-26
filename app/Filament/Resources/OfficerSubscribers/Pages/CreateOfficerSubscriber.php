<?php

namespace App\Filament\Resources\OfficerSubscribers\Pages;

use App\Filament\Resources\OfficerSubscribers\OfficerSubscriberResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOfficerSubscriber extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = OfficerSubscriberResource::class;
}
