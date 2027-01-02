<?php

namespace Tests\Engine;

use Tests\TestCase;

/** Versions minimales issues des audits du 17/12/2026 et du 02/01/2027 (docs/securite) : empêche un retour à une version concernée par un avis. */
class DependencySecurityFloorTest extends TestCase
{
    private const FLOOR = [
        'filament/filament' => '3.3.59',
        'filament/forms' => '3.3.59',
        'filament/tables' => '3.3.59',
        'filament/actions' => '3.3.59',
        'guzzlehttp/guzzle' => '7.19.1',
        'guzzlehttp/psr7' => '2.13.4',
        'laravel/framework' => '12.77.0',
        'egulias/email-validator' => '4.0.6',
        'league/commonmark' => '2.12.0',
        'league/csv' => '9.28.1',
        'livewire/livewire' => '3.8.12',
        'masterminds/html5' => '2.13.1',
        'mpdf/mpdf' => '8.4.0',
        'nesbot/carbon' => '3.15.2',
        'nette/utils' => '4.1.7',
        'symfony/http-foundation' => '7.4.27',
        'symfony/http-kernel' => '7.4.27',
        'symfony/mailer' => '7.4.27',
        'symfony/mime' => '7.4.27',
        'symfony/routing' => '7.4.27',
        'symfony/error-handler' => '7.4.27',
        'symfony/html-sanitizer' => '7.4.27',
        'vlucas/phpdotenv' => '5.8.1',
    ];

    public function test_locked_versions_are_not_below_the_audited_fixed_versions(): void
    {
        $lock = json_decode((string) file_get_contents(base_path('composer.lock')), true);
        $installed = collect($lock['packages'])->pluck('version', 'name');

        foreach (self::FLOOR as $package => $minimum) {
            $this->assertTrue($installed->has($package), "$package absent du fichier de versions");
            $this->assertTrue(
                version_compare(ltrim($installed[$package], 'v'), $minimum, '>='),
                "$package {$installed[$package]} est inférieur à la version corrigée $minimum"
            );
        }
    }
}
