<?php

declare(strict_types=1);

use App\Enums\FailureCategory;
use App\Http\Middleware\AssignOperationId;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Services\Http\ErrorPage;
use App\Services\Logging\FailureReport;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignOperationId::class);

        $middleware->redirectUsersTo(static fn (): string => route('profile', absolute: false));

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->context(static fn (Throwable $e): array => ['failure' => FailureCategory::fromException($e)->value]);

        $exceptions->report(static fn (Throwable $e): bool => ! resolve(FailureReport::class)->log($e, $exceptions->handler->contextForException($e)));

        $exceptions->respond(static fn (Response $response, Throwable $e, Request $request): Response => resolve(ErrorPage::class)->replace($response, $request));
    })->create();
