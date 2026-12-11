<?php

namespace App\Filament\Admin\Resources\BookingResource\Pages;

use App\Filament\Admin\Resources\BookingResource;
use App\Filament\Shared\BookingActions;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        return __($this->record->isRequest() ? 'partner.request' : 'partner.booking').' '.$this->record->reference;
    }

    protected function getHeaderActions(): array
    {
        return [...BookingActions::all('admin', Action::class), BookingActions::addNote()];
    }
}
