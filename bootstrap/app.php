<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Exceptions\NonPublicComponentMethodCall;
use Livewire\Exceptions\PropertyNotFoundException;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: ['csp-report', 'webhooks/mail/*']);
        // Les proxys de confiance (Cloudflare) sont déclarés dans AppServiceProvider à partir de config('hl.trusted_proxies').
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Requête Livewire fabriquée (propriété ou méthode inexistante, propriété verrouillée, valeur du mauvais type) : refus propre, sans page d'erreur 500.
        $forged = [
            PublicPropertyNotFoundException::class, PropertyNotFoundException::class, MethodNotFoundException::class,
            NonPublicComponentMethodCall::class, CannotUpdateLockedPropertyException::class,
        ];
        $exceptions->dontReport($forged);
        $exceptions->render(function (Throwable $e, Request $request) use ($forged) {
            if (! $request->hasHeader('X-Livewire')) {
                return null;
            }
            foreach ([...$forged, TypeError::class] as $class) {
                if ($e instanceof $class) {
                    return response()->json(['message' => __('booking.invalid_request')], 400);
                }
            }

            return null;
        });
    })->create();
