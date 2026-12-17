<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** Liens de suivi renvoyés à la demande du client, à l'adresse de ses réservations. */
class BookingRecoveryMail extends Mailable
{
    /** @param  Collection<int, Booking>  $bookings */
    public function __construct(public Collection $bookings) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('emails.recovery.subject'), replyTo: [new Address(config('hl.contact_email'))]);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.booking-recovery');
    }
}
