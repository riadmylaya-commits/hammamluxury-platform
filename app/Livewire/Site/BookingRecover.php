<?php

namespace App\Livewire\Site;

use App\Domain\Security\Honeypot;
use App\Jobs\SendBookingRecovery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * « Retrouver ma réservation » : le client saisit son adresse ; le lien de suivi est renvoyé à cette adresse si, et seulement si,
 * elle est celle d'une réservation. L'écran n'affiche jamais rien d'une réservation et répond de la même façon dans tous les cas
 * (adresse connue ou non, limite atteinte, robot) : il ne permet ni de consulter une réservation, ni de savoir si une adresse en a une.
 */
#[Layout('components.layouts.site')]
class BookingRecover extends Component
{
    public const PER_IP = 5;

    public const PER_EMAIL = 2;

    public string $email = '';

    public string $hp_website = '';

    public int $hp_started_at = 0;

    public bool $sent = false;

    public function mount(): void
    {
        abort_unless(config('hl.booking_recovery'), 404);
        $this->hp_started_at = now()->timestamp;
    }

    public function send(): void
    {
        abort_unless(config('hl.booking_recovery'), 404);
        $this->email = trim($this->email);
        $this->validate(['email' => 'required|email|max:190']);
        $email = mb_strtolower(trim($this->email));
        $this->reset('email');
        $this->sent = true;

        if (Honeypot::isSpam([Honeypot::FIELD => $this->hp_website, Honeypot::STARTED_FIELD => $this->hp_started_at])) {
            return;
        }
        // Limites silencieuses : par connexion (une heure) et par adresse (un jour), pour qu'une tierce personne ne puisse ni
        // essayer des adresses en série, ni faire envoyer des e-mails répétés à quelqu'un.
        $ip = 'booking-recover:ip:'.request()->ip();
        $address = 'booking-recover:email:'.sha1($email);
        if (RateLimiter::tooManyAttempts($ip, self::PER_IP) || RateLimiter::tooManyAttempts($address, self::PER_EMAIL)) {
            return;
        }
        RateLimiter::hit($ip, 3600);
        RateLimiter::hit($address, 86400);

        // Toujours mis en file, que l'adresse soit connue ou non : le temps de réponse de l'écran ne révèle rien.
        SendBookingRecovery::dispatch($email, app()->getLocale());
    }

    public function render(): View
    {
        return view('livewire.site.booking-recover')->title(__('booking.recover.title'));
    }
}
