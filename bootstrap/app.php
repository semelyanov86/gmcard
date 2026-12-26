<?php

declare(strict_types=1);

use App\Enums\FailureCategory;
use App\Http\Middleware\AssignOperationId;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Services\Logging\FailureReport;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignOperationId::class);

        $middleware->encryptCookies(except: ['sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->context(static fn (Throwable $e): array => ['failure' => FailureCategory::fromException($e)->value]);

        $exceptions->report(static fn (Throwable $e): bool => ! resolve(FailureReport::class)->log($e, $exceptions->handler->contextForException($e)));
    })->create();
