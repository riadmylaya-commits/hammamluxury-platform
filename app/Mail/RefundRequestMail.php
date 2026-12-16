<?php

namespace App\Mail;

use App\Models\BookingRefundRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Demande de remboursement : `requested` (administration), `accepted` | `refused` (partenaire). Jamais adressé au client. */
class RefundRequestMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public BookingRefundRequest $request, public string $event) {}

    public function envelope(): Envelope
    {
        $b = $this->request->booking;

        return new Envelope(subject: __("emails.refund_request.{$this->event}.subject", ['ref' => $b->reference, 'spa' => $b->spa->name]), replyTo: [new Address(config('hl.contact_email'))]);
    }

    public function content(): Content
    {
        $b = $this->request->booking;
        $url = $this->event === 'requested' ? url('/admin/booking-refund-requests') : url('/partenaire/'.$b->spa->slug.'/bookings/'.$b->id);

        return new Content(markdown: 'emails.refund-request', with: ['request' => $this->request, 'booking' => $b, 'event' => $this->event, 'url' => $url]);
    }
}
