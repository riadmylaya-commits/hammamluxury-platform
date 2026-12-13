<?php

namespace Tests\Engine;

use App\Support\RecordId;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use RuntimeException;
use Tests\TestCase;
use TypeError;

/** Requêtes Livewire fabriquées : refus propre (400) sans détail technique ; identifiants stricts. */
class ForgedLivewireRequestTest extends TestCase
{
    public function test_forged_livewire_updates_get_a_clean_400_without_technical_detail(): void
    {
        config(['app.debug' => true]);
        $request = Request::create('/livewire/update', 'POST');
        $request->headers->set('X-Livewire', 'true');
        foreach ([
            new PublicPropertyNotFoundException('partner_id', 'app.filament.partner.pages.commission-statement'),
            new CannotUpdateLockedPropertyException('selected'),
            new MethodNotFoundException('dropTable'),
            new TypeError('App\\Filament\\Partner\\Pages\\Invoices::select(): Argument #1 ($id) must be of type int, array given'),
        ] as $e) {
            $response = app(ExceptionHandler::class)->render($request, $e);
            $this->assertSame(400, $response->getStatusCode(), $e::class);
            $this->assertSame(['message' => __('booking.invalid_request')], json_decode($response->getContent(), true));
            foreach (['partner_id', 'commission-statement', 'Invoices', 'selected', 'dropTable', 'Argument'] as $leak) {
                $this->assertStringNotContainsString($leak, $response->getContent());
            }
        }
        // Hors Livewire, et pour les autres erreurs, le traitement habituel est conservé.
        config(['app.debug' => false]);
        $this->assertSame(500, app(ExceptionHandler::class)->render($request, new RuntimeException('x'))->getStatusCode());
        $this->assertSame(500, app(ExceptionHandler::class)->render(Request::create('/'), new TypeError('x'))->getStatusCode());
    }

    public function test_record_ids_are_strict(): void
    {
        $this->assertSame(18, RecordId::from(18));
        $this->assertSame(18, RecordId::from('18'));
        foreach ([[6, 18], [18], '18abc', ' 18', '-18', '+18', '1e3', '018', '0', 0, -3, null, true, 1.0, '', '../18'] as $value) {
            $this->assertSame(0, RecordId::from($value), var_export($value, true));
        }
    }
}
