<?php

namespace App\Filament\Admin\Resources\UndeliveredEmailResource\Pages;

use App\Filament\Admin\Resources\UndeliveredEmailResource;
use Filament\Resources\Pages\ListRecords;

class ListUndeliveredEmails extends ListRecords
{
    protected static string $resource = UndeliveredEmailResource::class;
}
