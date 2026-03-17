<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'check.subscription' => \App\Http\Middleware\CheckSubscription::class,
            'ensure.bar.access' => \App\Http\Middleware\EnsureBarAccess::class,
            'ensure.bar.admin' => \App\Http\Middleware\EnsureBarAdmin::class,
            'ensure.bar.admin.or.waiter' => \App\Http\Middleware\EnsureBarAdminOrWaiter::class,
            'ensure.super.admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
