<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Retour du service d'envoi (rejet, plainte) arrivé sans identifiant d'e-mail reconnu : aucune réservation n'est marquée,
 * l'administrateur vérifie à la main quelles réservations de cette adresse sont concernées.
 */
class MailReturn extends Model
{
    protected $guarded = [];

    protected $casts = ['handled_at' => 'datetime'];

    /** Références des réservations ayant reçu un e-mail à cette adresse (aide à la vérification, sans attribution). */
    public function candidateReferences(): array
    {
        return BookingNotification::where('recipient', $this->recipient)->with('booking:id,reference')->latest('id')->limit(20)->get()
            ->pluck('booking.reference')->unique()->values()->all();
    }
}
