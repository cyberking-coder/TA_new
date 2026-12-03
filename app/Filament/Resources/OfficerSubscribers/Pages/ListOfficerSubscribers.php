<?php

namespace App\Filament\Resources\OfficerSubscribers\Pages;

use App\Filament\Resources\OfficerSubscribers\OfficerSubscriberResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOfficerSubscribers extends ListRecords
{
    protected static string $resource = OfficerSubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
    public function getSubheading(): ?string
    {
        return 'Everyone who signed up on the Officer SMS Alerts form. Export to CSV, filter by verified / unsubscribed, or feed into a newsletter.';
    }
}
