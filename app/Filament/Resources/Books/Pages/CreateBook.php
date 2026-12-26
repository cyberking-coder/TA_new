<?php

namespace App\Filament\Resources\Books\Pages;

use App\Filament\Resources\Books\BookResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBook extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToList;

    protected static string $resource = BookResource::class;
}
