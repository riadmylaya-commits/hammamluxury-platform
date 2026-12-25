<?php

namespace Tests\Engine;

use App\Domain\Security\TwoFactor;
use App\Filament\Shared\Pages\TwoFactorChallenge;
use App\Filament\Shared\Pages\TwoFactorSetup;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Auth\Login;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

/** Double authentification : obligatoire Admin, facultative Partenaire, codes de secours, journal des connexions. */
class TwoFactorTest extends BookingFlowTestCase
{
    private User $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['hl.security.admin_2fa_required' => true]);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]);
        $this->owner = $this->spa->partner->user;
    }

    private function totp(string $secret): string
    {
        return (new Google2FA)->getCurrentOtp($secret);
    }

    /** @return list<string> */
    private function enableFor(User $user): array
    {
        $tf = app(TwoFactor::class);
        $secret = $tf->generateSecret();
        $codes = $tf->enable($user, $secret, $this->totp($secret));
        // Simule l'écoulement d'une période TOTP (l'activation a consommé le code courant).
        $user->forceFill(['two_factor_last_used_at' => (int) $user->two_factor_last_used_at - 2])->save();
        session()->flush();

        return [$secret, $codes];
    }

    public function test_admin_without_2fa_is_forced_to_setup_page(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertRedirect('/admin/securite');
        $this->actingAs($this->admin)->get('/admin/spas')->assertRedirect('/admin/securite');
        $this->actingAs($this->admin)->get('/admin/securite')->assertOk()->assertSee('obligatoire');
    }

    public function test_partner_without_2fa_is_not_blocked(): void
    {
        $this->actingAs($this->owner)->get('/partenaire/'.$this->spa->slug)->assertOk();
        $this->actingAs($this->owner)->get('/partenaire/securite')->assertOk()->assertSee('Activer');
    }

    public function test_admin_enables_2fa_with_a_valid_code_and_gets_recovery_codes(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);

        $page = Livewire::test(TwoFactorSetup::class);
        $secret = $page->get('secret');
        $this->assertNotEmpty($secret);

        $page->fillForm(['code' => '000000'])->call('enable')->assertHasFormErrors(['code']);
        $this->assertFalse($this->admin->fresh()->hasTwoFactor());

        $page->fillForm(['code' => $this->totp($secret)])->call('enable')->assertHasNoFormErrors();
        $admin = $this->admin->fresh();
        $this->assertTrue($admin->hasTwoFactor());
        $this->assertCount(TwoFactor::RECOVERY_CODES, $page->get('recoveryCodes'));
        $this->assertCount(TwoFactor::RECOVERY_CODES, $admin->two_factor_recovery_codes);
        $this->assertNotSame($secret, $admin->getRawOriginal('two_factor_secret'), 'secret stocké chiffré');
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.2fa_enabled', 'user_id' => $admin->id]);

        $this->get('/admin')->assertOk();
    }

    public function test_user_with_2fa_must_pass_challenge_each_session(): void
    {
        [$secret] = $this->enableFor($this->admin);

        $this->actingAs($this->admin)->get('/admin/spas')->assertRedirect('/admin/securite/verification');
        $this->get('/admin/securite/verification')->assertOk();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $page = Livewire::test(TwoFactorChallenge::class);
        $page->fillForm(['code' => '123456'])->call('verify')->assertHasFormErrors(['code']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.2fa_failed', 'user_id' => $this->admin->id]);

        $page->fillForm(['code' => $this->totp($secret)])->call('verify')->assertHasNoFormErrors()->assertRedirect('/admin/spas');
        $this->get('/admin/spas')->assertOk();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.2fa_passed', 'user_id' => $this->admin->id]);
    }

    public function test_totp_code_cannot_be_replayed(): void
    {
        [$secret] = $this->enableFor($this->admin);
        $tf = app(TwoFactor::class);
        $code = $this->totp($secret);

        $this->assertTrue($tf->challenge($this->admin->fresh(), $code));
        session()->flush();
        $this->assertFalse($tf->challenge($this->admin->fresh(), $code), 'un code TOTP déjà utilisé est refusé');
    }

    public function test_recovery_code_works_once(): void
    {
        [, $codes] = $this->enableFor($this->owner);
        $tf = app(TwoFactor::class);

        $this->assertTrue($tf->challenge($this->owner->fresh(), $codes[0]));
        $this->assertCount(TwoFactor::RECOVERY_CODES - 1, $this->owner->fresh()->two_factor_recovery_codes);
        session()->flush();
        $this->assertFalse($tf->challenge($this->owner->fresh(), $codes[0]));
        $this->assertTrue($tf->challenge($this->owner->fresh(), $codes[1]));
    }

    public function test_partner_can_disable_but_admin_cannot(): void
    {
        [$secret] = $this->enableFor($this->owner);
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        $this->actingAs($this->owner);
        app(TwoFactor::class)->markPassed($this->owner);

        Livewire::test(TwoFactorSetup::class)
            ->callAction('disable', ['password' => 'wrong', 'code' => '000000'])->assertHasActionErrors(['password']);
        $this->assertTrue($this->owner->fresh()->hasTwoFactor());

        $this->owner->forceFill(['password' => 'secret-test'])->save();
        Livewire::test(TwoFactorSetup::class)
            ->callAction('disable', ['password' => 'secret-test', 'code' => $this->totp($secret)])->assertHasNoActionErrors();
        $this->assertFalse($this->owner->fresh()->hasTwoFactor());
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.2fa_disabled', 'user_id' => $this->owner->id]);

        $this->enableFor($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);
        app(TwoFactor::class)->markPassed($this->admin);
        Livewire::test(TwoFactorSetup::class)->assertActionHidden('disable');
    }

    public function test_admin_changes_own_password_with_current_password_and_code_keeping_2fa(): void
    {
        [$secret] = $this->enableFor($this->admin);
        $this->admin->forceFill(['remember_token' => 'ancien-jeton'])->save();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);
        app(TwoFactor::class)->markPassed($this->admin);
        // Un mot de passe qui ressemble à une empreinte bcrypt doit être haché comme les autres, et non enregistré tel quel.
        $new = '$2y$12$'.str_repeat('Ab1', 17).'Ab';

        // Mauvais mot de passe actuel, nouveau trop faible, confirmation différente, nouveau identique à l'ancien : refusés.
        Livewire::test(TwoFactorSetup::class)
            ->callAction('changePassword', ['password' => 'faux', 'new_password' => $new, 'new_password_confirmation' => $new, 'code' => $this->totp($secret)]);
        $this->assertTrue(Hash::check('secret-test', $this->admin->fresh()->password));
        $this->assertSame(1, ActivityLog::where('action', 'auth.password_change_failed')->where('user_id', $this->admin->id)->count());
        $long = str_repeat('Aa1é', 20);
        Livewire::test(TwoFactorSetup::class)
            ->callAction('changePassword', ['password' => 'secret-test', 'new_password' => $long, 'new_password_confirmation' => $long, 'code' => $this->totp($secret)])
            ->assertHasActionErrors(['new_password']);
        Livewire::test(TwoFactorSetup::class)
            ->callAction('changePassword', ['password' => 'secret-test', 'new_password' => 'court', 'new_password_confirmation' => 'court', 'code' => $this->totp($secret)])
            ->assertHasActionErrors(['new_password']);
        Livewire::test(TwoFactorSetup::class)
            ->callAction('changePassword', ['password' => 'secret-test', 'new_password' => $new, 'new_password_confirmation' => $new.'x', 'code' => $this->totp($secret)])
            ->assertHasActionErrors(['new_password_confirmation']);
        // Code de double authentification faux : refusé, rien ne change.
        Livewire::test(TwoFactorSetup::class)
            ->callAction('changePassword', ['password' => 'secret-test', 'new_password' => $new, 'new_password_confirmation' => $new, 'code' => '000000']);
        $this->assertTrue(Hash::check('secret-test', $this->admin->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_change_failed', 'user_id' => $this->admin->id]);

        session()->put('password_hash_web', 'empreinte-de-l-ancien-mot-de-passe');
        Livewire::test(TwoFactorSetup::class)
            ->callAction('changePassword', ['password' => 'secret-test', 'new_password' => $new, 'new_password_confirmation' => $new, 'code' => $this->totp($secret)])
            ->assertHasNoActionErrors();

        $admin = $this->admin->fresh();
        $this->assertTrue(Hash::check($new, $admin->password));
        $this->assertFalse(Hash::check('secret-test', $admin->password));
        $this->assertTrue($admin->hasTwoFactor());
        $this->assertSame($secret, $admin->two_factor_secret);
        $this->assertNotSame('ancien-jeton', $admin->remember_token);
        $this->assertFalse(session()->has('password_hash_web'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_changed', 'user_id' => $this->admin->id]);
        $this->assertStringNotContainsString($new, (string) ActivityLog::where('user_id', $this->admin->id)->get()->toJson());
    }

    public function test_a_session_opened_with_the_old_password_is_closed_after_the_change(): void
    {
        $this->actingAs($this->owner)->get('/partenaire/securite')->assertOk();
        $this->owner->forceFill(['password' => 'Nouveau-Secret-2026'])->save();
        $this->get('/partenaire/securite')->assertRedirect();
        $this->assertGuest();
    }

    public function test_a_livewire_request_from_a_session_opened_with_the_old_password_is_refused(): void
    {
        $html = $this->actingAs($this->owner)->get('/partenaire/securite')->assertOk()->getContent();
        preg_match('/wire:snapshot="([^"]+)"[^>]*wire:id="[^"]+"[^>]*>\s*<div class="fi-simple-page/', $html, $m) ?: preg_match('/wire:snapshot="([^"]+)"/', $html, $m);
        $post = fn () => $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', [
            '_token' => csrf_token(),
            'components' => [['snapshot' => html_entity_decode($m[1]), 'updates' => [], 'calls' => []]],
        ]);
        $post()->assertOk();

        $this->owner->forceFill(['password' => 'Nouveau-Secret-2026'])->save();
        $this->assertNotSame(200, $post()->getStatusCode());
        $this->assertGuest();
    }

    public function test_new_password_limit_is_counted_in_bytes_so_accented_characters_are_never_cut(): void
    {
        $this->owner->forceFill(['password' => 'secret-test'])->save();
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        $this->actingAs($this->owner);
        $change = fn (string $new) => Livewire::test(TwoFactorSetup::class)
            ->callAction('changePassword', ['password' => 'secret-test', 'new_password' => $new, 'new_password_confirmation' => $new]);

        // 70 caractères dont 3 accentués : 73 octets, refusé alors que le nombre de caractères est sous 72.
        $tooLong = 'Aa1'.str_repeat('é', 3).str_repeat('x', 64);
        $this->assertSame([70, 73], [mb_strlen($tooLong), strlen($tooLong)]);
        $change($tooLong)->assertHasActionErrors(['new_password']);
        $this->assertTrue(Hash::check('secret-test', $this->owner->fresh()->password));

        // 69 caractères dont 3 accentués : 72 octets exactement, accepté et retenu en entier, dernier caractère compris.
        $limit = 'Aa1'.str_repeat('x', 63).str_repeat('é', 3);
        $this->assertSame([69, 72], [mb_strlen($limit), strlen($limit)]);
        $change($limit)->assertHasNoActionErrors();
        $stored = $this->owner->fresh()->password;
        $this->assertTrue(Hash::check($limit, $stored));
        $this->assertFalse(Hash::check(mb_substr($limit, 0, -1).'e', $stored));
        $this->assertFalse(Hash::check(mb_substr($limit, 0, -1), $stored));
    }

    public function test_password_change_is_rate_limited(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        $this->owner->forceFill(['password' => 'secret-test'])->save();
        $this->actingAs($this->owner);
        [$secret] = $this->enableFor($this->owner);
        $this->actingAs($this->owner);
        app(TwoFactor::class)->markPassed($this->owner);
        // Les essais avec un mauvais mot de passe actuel comptent aussi dans la limite.
        $data = ['password' => 'devine', 'new_password' => 'Nouveau-Secret-2026', 'new_password_confirmation' => 'Nouveau-Secret-2026', 'code' => '000000'];
        for ($i = 0; $i < 5; $i++) {
            Livewire::test(TwoFactorSetup::class)->callAction('changePassword', $data);
        }
        Livewire::test(TwoFactorSetup::class)->callAction('changePassword', ['password' => 'secret-test', 'code' => $this->totp($secret)] + $data);
        $this->assertTrue(Hash::check('secret-test', $this->owner->fresh()->password));
    }

    public function test_login_attempts_are_journaled(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(Login::class)
            ->fillForm(['email' => $this->admin->email, 'password' => 'bad-password'])->call('authenticate');
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login_failed']);
        $this->assertSame(1, ActivityLog::where('action', 'auth.login_failed')->whereJsonContains('properties->email', $this->admin->email)->count());

        Livewire::test(Login::class)
            ->fillForm(['email' => $this->admin->email, 'password' => 'secret-test'])->call('authenticate');
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $this->admin->id]);
    }
}
