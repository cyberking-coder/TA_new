<?php

namespace App\Filament\Resources\SoldierSubscribers\Pages;

use App\Filament\Resources\SoldierSubscribers\SoldierSubscriberResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSoldierSubscriber extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = SoldierSubscriberResource::class;
}
