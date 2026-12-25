<?php

namespace App\Filament\Shared\Pages;

use App\Domain\Security\TwoFactor;
use App\Models\ActivityLog;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Activation / gestion de la double authentification (QR code, confirmation, codes de secours, désactivation). */
class TwoFactorSetup extends SimplePage implements HasForms
{
    use InteractsWithForms;

    protected static string $view = 'filament.pages.two-factor-setup';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public ?string $secret = null;

    /** @var list<string> */
    public array $recoveryCodes = [];

    public function mount(TwoFactor $twoFactor): void
    {
        if (! auth()->user()->hasTwoFactor()) {
            $this->secret = $twoFactor->generateSecret();
        }
        $this->form->fill();
    }

    public function getTitle(): string|Htmlable
    {
        return __('security.title');
    }

    public function getHeading(): string|Htmlable
    {
        return __('security.title');
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('code')->label(__('security.code'))->required()->autocomplete('one-time-code')->maxLength(6),
        ])->statePath('data');
    }

    public function qrSvg(TwoFactor $twoFactor): string
    {
        return $this->secret ? $twoFactor->qrSvg(auth()->user(), $this->secret) : '';
    }

    public function enable(TwoFactor $twoFactor): void
    {
        $code = (string) ($this->form->getState()['code'] ?? '');
        $codes = $this->secret ? $twoFactor->enable(auth()->user(), $this->secret, $code) : null;

        if ($codes === null) {
            throw ValidationException::withMessages(['data.code' => __('security.invalid_code')]);
        }

        $this->recoveryCodes = $codes;
        $this->secret = null;
        $this->form->fill();
        Notification::make()->title(__('security.enabled'))->success()->send();
    }

    public function regenerateAction(): Action
    {
        return Action::make('regenerate')->label(__('security.regenerate'))->color('gray')->icon('heroicon-o-arrow-path')
            ->requiresConfirmation()
            ->form([
                TextInput::make('password')->label(__('security.current_password'))->password()->required()->currentPassword(),
                TextInput::make('code')->label(__('security.code'))->required()->maxLength(12),
            ])
            ->action(function (array $data, TwoFactor $twoFactor) {
                if (! $twoFactor->challenge(auth()->user(), $data['code'])) {
                    Notification::make()->title(__('security.invalid_code'))->danger()->send();

                    return;
                }
                $this->recoveryCodes = $twoFactor->regenerateRecoveryCodes(auth()->user());
                Notification::make()->title(__('security.regenerated'))->success()->send();
            });
    }

    public function disableAction(): Action
    {
        return Action::make('disable')->label(__('security.disable'))->color('danger')->icon('heroicon-o-shield-exclamation')
            ->visible(fn () => auth()->user()->hasTwoFactor() && ! auth()->user()->mustEnableTwoFactor())
            ->requiresConfirmation()->modalDescription(__('security.disable_confirm'))
            ->form([
                TextInput::make('password')->label(__('security.current_password'))->password()->required()->currentPassword(),
                TextInput::make('code')->label(__('security.code'))->required()->maxLength(12),
            ])
            ->action(function (array $data, TwoFactor $twoFactor) {
                $user = auth()->user();
                if (! Hash::check($data['password'], $user->password) || ! $twoFactor->challenge($user, $data['code'])) {
                    Notification::make()->title(__('security.invalid_code'))->danger()->send();

                    return;
                }
                $twoFactor->disable($user);
                $this->recoveryCodes = [];
                $this->secret = $twoFactor->generateSecret();
                Notification::make()->title(__('security.disabled'))->success()->send();
            });
    }

    /**
     * Changement du mot de passe par son titulaire : mot de passe actuel exigé, code de double authentification exigé
     * si elle est active (elle n'est jamais modifiée ici). Les autres sessions et la connexion mémorisée sont fermées.
     */
    public function changePasswordAction(): Action
    {
        return Action::make('changePassword')->label(__('security.change_password'))->color('gray')->icon('heroicon-o-key')
            ->modalDescription(__('security.change_password_help'))
            ->form([
                TextInput::make('password')->label(__('security.current_password'))->password()->required(),
                TextInput::make('new_password')->label(__('security.new_password'))->password()->revealable()->required()
                    ->rule(Password::min(12)->letters()->mixedCase()->numbers())->different('password')
                    // bcrypt ne retient que 72 octets : au-delà, la fin du mot de passe serait ignorée sans avertissement.
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) {
                        if (strlen((string) $value) > 72) {
                            $fail(__('security.new_password_too_long'));
                        }
                    })
                    ->autocomplete('new-password')->helperText(__('security.new_password_help')),
                TextInput::make('new_password_confirmation')->label(__('security.new_password_confirmation'))->password()->revealable()->required()
                    ->same('new_password')->autocomplete('new-password'),
                TextInput::make('code')->label(__('security.code'))->required()->maxLength(12)->autocomplete('one-time-code')
                    ->visible(fn () => auth()->user()->hasTwoFactor()),
            ])
            ->action(function (array $data, TwoFactor $twoFactor, Action $action) {
                $user = auth()->user();
                $key = 'password-change:'.$user->getKey();
                if (RateLimiter::tooManyAttempts($key, 5)) {
                    Notification::make()->title(__('security.throttled', ['seconds' => RateLimiter::availableIn($key)]))->danger()->send();
                    $action->halt();
                }
                RateLimiter::hit($key, 600);
                if (! Hash::check($data['password'], $user->password) || ($user->hasTwoFactor() && ! $twoFactor->challenge($user, (string) ($data['code'] ?? '')))) {
                    ActivityLog::record('auth.password_change_failed', $user);
                    Notification::make()->title(__('security.password_change_refused'))->danger()->send();
                    $action->halt();
                }
                $user->forceFill(['password' => Hash::make($data['new_password']), 'remember_token' => Str::random(60)])->save();
                // La session en cours reprend l'empreinte du nouveau mot de passe ; toutes les autres sont fermées à leur prochaine page.
                session()->forget('password_hash_'.auth()->getDefaultDriver());
                RateLimiter::clear($key);
                ActivityLog::record('auth.password_changed', $user);
                Notification::make()->title(__('security.password_changed'))->success()->send();
            });
    }

    public function continueUrl(): string
    {
        return filament()->getUrl();
    }
}
