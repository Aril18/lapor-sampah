<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class, \App\Http\Middleware\RestrictStaffAccess::class, \App\Http\Middleware\HandleInertiaRequests::class]);
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\SetLocale::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $exception, \Illuminate\Http\Request $request) {
            if ($exception->getStatusCode() === 403 && ! $request->expectsJson()) {
                \Inertia\Inertia::setRootView('react');
                \Inertia\Inertia::share(app(\App\Http\Middleware\HandleInertiaRequests::class)->share($request));
                return \Inertia\Inertia::render('Errors/Forbidden')->toResponse($request)->setStatusCode(403);
            }
            return null;
        });
    })->create();
