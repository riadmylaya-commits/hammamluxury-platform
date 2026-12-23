<?php

namespace App\Support;

/** Mode essai : ouvert par un administrateur connecté, pour sa seule session. Rien de ce que saisit un client ne peut l'activer. */
class TestMode
{
    private const KEY = 'hl.test_mode';

    public static function active(): bool
    {
        return (bool) auth()->user()?->isAdmin() && session()->get(self::KEY) === true;
    }

    public static function set(bool $on): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        $on ? session()->put(self::KEY, true) : session()->forget(self::KEY);
    }
}
