<?php

namespace Tests\Feature;

use App\Models\Spa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Les données d'essai de charge ne se créent que dans une base isolée dont le nom finit par « _charge ». */
class LoadSeedGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_load_seed_is_refused_outside_an_isolated_load_database(): void
    {
        $this->artisan('hl:load-seed', ['--spas' => 1])->assertFailed();

        $this->assertSame(0, Spa::where('slug', 'like', 'charge-%')->count());
    }
}
