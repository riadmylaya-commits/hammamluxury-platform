<?php

namespace Tests\Feature;

use App\Models\Spa;
use App\Models\SpaPhoto;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederPhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_photos_are_local_files_without_external_request(): void
    {
        Storage::fake(SpaPhoto::DISK);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);

        $photos = SpaPhoto::all();
        $this->assertNotEmpty($photos);
        foreach ($photos as $photo) {
            $this->assertStringStartsWith('spas/demo/', $photo->path);
            Storage::disk(SpaPhoto::DISK)->assertExists($photo->path);
        }
        $spa = Spa::where('slug', 'riad-sara-spa')->firstOrFail();
        foreach (['fr' => 'Fiche de démonstration', 'en' => 'Demonstration listing'] as $locale => $title) {
            $this->get("/$locale/spa/{$spa->slug}")->assertOk()->assertSee($title);
        }
        $spa->photos()->delete();
        $this->get("/fr/spa/{$spa->slug}")->assertOk()->assertSee('Fiche de démonstration'); // marqueur is_demo, indépendant des photographies
        $spa->update(['is_demo' => false]);
        $this->get("/fr/spa/{$spa->slug}")->assertOk()->assertDontSee('Fiche de démonstration');
        $this->assertStringNotContainsString('picsum', $this->get('/fr')->headers->get('Content-Security-Policy', '').$this->get('/fr')->headers->get('Content-Security-Policy-Report-Only', ''));
    }
}
