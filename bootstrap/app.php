<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo('/');
        $middleware->trimStrings(except: ['senha']);
    })
    ->withExceptions(function (Exceptions $excecoes): void {
        $excecoes->dontFlash(['senha']);
        $excecoes->shouldRenderJsonWhen(fn (Request $requisicao): bool => $requisicao->is('api/*', 'consultas/*') || $requisicao->expectsJson());
        $excecoes->report(function (QueryException $excecao): ?bool {
            if (request()->isMethod('POST') && request()->is('api/compras/registrar', 'api/integracoes/woocommerce')) {
                Log::error('Falha de banco ao receber compra.', ['sqlstate' => $excecao->getCode()]);

                return false;
            }

            return null;
        });
    })->create();
