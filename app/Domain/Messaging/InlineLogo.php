<?php

namespace App\Domain\Messaging;

use App\Support\DocumentLogo;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;

/**
 * Le logo voyage dans l'e-mail lui-même (image jointe « en ligne ») au lieu d'être chargé depuis le site :
 * il s'affiche même quand le site est protégé par mot de passe (staging) ou que la messagerie bloque les images distantes,
 * et son affichage ne déclenche aucune requête vers nos serveurs.
 */
class InlineLogo
{
    public const CID = 'logo@hammamluxury';

    public function handle(MessageSending $event): void
    {
        $url = DocumentLogo::url(DocumentLogo::PATH);
        $html = $event->message->getHtmlBody();
        if ($url === null || ! is_string($html)) {
            return;
        }
        $src = 'src="'.e($url).'"';
        if (! str_contains($html, $src)) {
            return;
        }
        $event->message->html(str_replace($src, 'src="cid:'.self::CID.'"', $html));
        $part = (new DataPart(new File(public_path(DocumentLogo::PATH)), 'logo-hammamluxury.png', 'image/png'))->asInline();
        $part->setContentId(self::CID);
        $event->message->addPart($part);
    }
}
