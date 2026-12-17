<?php

namespace App\Filament\Admin\Resources\MailReturnResource\Pages;

use App\Filament\Admin\Resources\MailReturnResource;
use Filament\Resources\Pages\ListRecords;

class ListMailReturns extends ListRecords
{
    protected static string $resource = MailReturnResource::class;

    public function getSubheading(): ?string
    {
        return __('admin.mail_return_help');
    }
}
