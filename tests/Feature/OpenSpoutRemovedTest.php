<?php

namespace Tests\Feature;

use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class OpenSpoutRemovedTest extends TestCase
{
    public function test_openspout_is_not_installed(): void
    {
        $this->assertDirectoryDoesNotExist(base_path('vendor/openspout'));
        $this->assertFalse(class_exists(Writer::class));
        $this->assertFalse(class_exists(Reader::class));

        $lock = json_decode(file_get_contents(base_path('composer.lock')), true);
        $names = array_column(array_merge($lock['packages'], $lock['packages-dev']), 'name');
        $this->assertNotContains('openspout/openspout', $names);

        $composer = json_decode(file_get_contents(base_path('composer.json')), true);
        $this->assertArrayNotHasKey('audit', $composer['config'] ?? [], "L'avis ne doit pas être masqué.");
    }

    public function test_application_uses_no_filament_export_or_import(): void
    {
        foreach (Finder::create()->files()->name('*.php')->in([app_path(), resource_path('views')]) as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/\b(ExportAction|ExportBulkAction|ImportAction|Exporter|Importer|OpenSpout)\b/',
                $file->getContents(),
                $file->getRelativePathname().' : voir docs/securite/retrait-openspout.md',
            );
        }
    }
}
