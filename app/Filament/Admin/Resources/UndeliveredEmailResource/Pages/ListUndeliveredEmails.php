<?php

namespace App\Filament\Admin\Resources\UndeliveredEmailResource\Pages;

use App\Domain\Messaging\MailQuota;
use App\Filament\Admin\Resources\UndeliveredEmailResource;
use Filament\Resources\Pages\ListRecords;

class ListUndeliveredEmails extends ListRecords
{
    protected static string $resource = UndeliveredEmailResource::class;

    /** Envois comparés aux plafonds du service d'envoi, visibles sans dépendre d'une alerte par e-mail. */
    public function getSubheading(): ?string
    {
        $lines = [];
        foreach (MailQuota::usage() as $period => $u) {
            $lines[] = __('admin.mail_quota_'.$period, ['sent' => $u['sent'], 'limit' => $u['limit'], 'percent' => $u['percent']])
                .match (true) {
                    $u['reached'] => ' — '.__('admin.mail_quota_reached'),
                    $u['reserved'] => ' — '.__('admin.mail_quota_reserved'),
                    $u['warn'] => ' — '.__('admin.mail_quota_warn'),
                    default => '',
                };
        }

        return $lines ? implode(' · ', $lines) : null;
    }
}
