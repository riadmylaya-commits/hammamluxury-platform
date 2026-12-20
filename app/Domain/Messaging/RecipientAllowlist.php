<?php

namespace App\Domain\Messaging;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;

/**
 * Liste blanche des destinataires hors production (`HL_MAIL_ALLOWLIST`) : dès qu'un envoi réel est possible
 * (tout transport autre que « log », « array » ou « null »), un message dont un seul destinataire n'y figure pas est refusé
 * avant toute remise. Liste vide : rien ne part. La production n'est pas concernée.
 */
class RecipientAllowlist
{
    public const INERT_TRANSPORTS = ['log', 'array', 'null'];

    public function handle(MessageSending $event): void
    {
        if (app()->isProduction()) {
            return;
        }
        $mailer = $event->data['mailer'] ?? config('mail.default');
        if (in_array((string) config("mail.mailers.$mailer.transport", $mailer), self::INERT_TRANSPORTS, true)) {
            return;
        }
        $message = $event->message;
        $recipients = array_map(fn (Address $a) => mb_strtolower($a->getAddress()), [...$message->getTo(), ...$message->getCc(), ...$message->getBcc()]);
        $blocked = array_diff($recipients, config('hl.mail_allowlist', []));
        if ($blocked === [] && $recipients !== []) {
            return;
        }
        Log::warning('E-mail refusé : destinataire hors liste blanche', ['subject' => $message->getSubject(), 'blocked' => count($blocked)]);

        throw new \RuntimeException('E-mail refusé avant remise : '.count($blocked).' destinataire(s) hors de la liste blanche de cet environnement.');
    }
}
