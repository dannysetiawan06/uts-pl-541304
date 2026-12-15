<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->reportable(function (ValidationException $e) {
            $request = request();
            Log::warning('request_validation_failed', [
                'actor_user_id' => $request?->user()?->id ?? 'guest',
                'action' => ($request?->method() ?? 'HTTP').' '.($request?->path() ?? '/'),
                'reason' => 'validation_constraints_not_met',
                'failed_fields' => array_keys($e->errors()),
            ]);
        });
    })->create();
