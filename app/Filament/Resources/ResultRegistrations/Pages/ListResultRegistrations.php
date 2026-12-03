<?php

namespace App\Filament\Resources\ResultRegistrations\Pages;

use App\Filament\Resources\ResultRegistrations\ResultRegistrationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListResultRegistrations extends ListRecords
{
    protected static string $resource = ResultRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
    public function getSubheading(): ?string
    {
        return 'Candidates who registered to be alerted about exam results. Filter by exam, export to CSV, or bulk-delete rows after results are out.';
    }
}
