<?php

use App\Http\Middleware\EnsureTenantAuthenticated;
use App\Http\Middleware\EnsureTenantRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [HandleInertiaRequests::class]);
        $middleware->validateCsrfTokens(except: [
            'api/biometric/push',
        ]);
        $middleware->prependToPriorityList(
            SubstituteBindings::class,
            EnsureTenantRole::class,
        );
        $middleware->prependToPriorityList(
            EnsureTenantRole::class,
            EnsureTenantAuthenticated::class,
        );
        $middleware->prependToPriorityList(
            EnsureTenantAuthenticated::class,
            ResolveTenant::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
