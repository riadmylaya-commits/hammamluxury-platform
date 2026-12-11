<x-mail::message>
# Nouveau message via le formulaire Contact

**Nom{{ __('emails.colon') }}** {{ $name }}
**E-mail{{ __('emails.colon') }}** {{ $email }}
**Sujet{{ __('emails.colon') }}** {{ $topic }}
**Langue{{ __('emails.colon') }}** {{ strtoupper($lang) }} · **IP{{ __('emails.colon') }}** {{ $ip ?: '—' }}

<x-mail::panel>
{!! nl2br(e($body)) !!}
</x-mail::panel>

Répondez directement à cet e-mail pour écrire à l'expéditeur.

{{ config('app.name') }}
</x-mail::message>
