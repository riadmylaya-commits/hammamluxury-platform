<div class="card prose" style="margin:16px auto 32px;max-width:560px;padding:24px 20px">
    <h1>{{ __('booking.recover.title') }}</h1>

    @if (! $available)
        <div class="notice info" role="status" style="margin:12px 0"><b>{{ __('booking.recover.unavailable_title') }}</b><br>{{ __('booking.recover.unavailable_body') }}</div>
    @elseif ($sent)
        <div class="notice ok" role="status" style="margin:12px 0"><b>{{ __('booking.recover.sent_title') }}</b><br>{{ __('booking.recover.sent_body') }}</div>
    @else
        <p>{{ __('booking.recover.intro') }}</p>
        <form wire:submit="send" class="frm">
            <div class="fld"><label for="r-email">{{ __('booking.recover.email') }}</label><input id="r-email" class="inp" type="email" wire:model="email" required maxlength="190" autocomplete="email" inputmode="email" dir="ltr">@error('email')<span class="ferr">{{ $message }}</span>@enderror</div>
            <div class="hp" aria-hidden="true"><input type="text" wire:model="hp_website" tabindex="-1" autocomplete="off"></div>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('booking.recover.send') }}</button>
        </form>
    @endif

    <p class="muted small" style="margin-top:22px">{{ __('booking.recover.help') }} <a href="{{ route('contact') }}">{{ __('pages.contact.nav') }}</a></p>
</div>
