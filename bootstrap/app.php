<?php

use App\Http\Middleware\ContaAtiva;
use App\Http\Middleware\ExigirAdmin;
use App\Http\Middleware\ExigirDoisFatores;
use App\Http\Middleware\LimitarRecuperacaoDeSenha;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SecurityHeaders::class,
            LimitarRecuperacaoDeSenha::class,
        ]);
        $middleware->alias([
            '2fa' => ExigirDoisFatores::class,
            'conta-ativa' => ContaAtiva::class,
            'admin' => ExigirAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
