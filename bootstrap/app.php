<?php

use App\Http\Middleware\AdminSecurityHeaders;
use App\Http\Middleware\EnsureAdminSession;
use App\Http\Middleware\EnsureRegistrationIsOpen;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureAdminSession::class);
        $middleware->prependToPriorityList(StartSession::class, EnsureRegistrationIsOpen::class);
        $middleware->alias([
            'admin.session' => EnsureAdminSession::class,
            'admin.headers' => AdminSecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
