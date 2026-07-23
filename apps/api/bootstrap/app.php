<?php

use App\Http\Middleware\Idempotency;
use App\Http\Middleware\RequestId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(null);
        $middleware->statefulApi();
        $middleware->prepend(RequestId::class);
        $middleware->alias(['idempotent' => Idempotency::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json(['error' => [
                'code' => 'VALIDATION_FAILED',
                'message' => 'One or more fields are invalid.',
                'retryable' => false,
                'retryAfterSeconds' => null,
                'requestId' => $request->attributes->get('request_id'),
                'fieldErrors' => $exception->errors(),
            ]], 422);
        });
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json(['error' => [
                'code' => 'UNAUTHENTICATED',
                'message' => 'Your session expired. Sign in to continue.',
                'retryable' => false,
                'retryAfterSeconds' => null,
                'requestId' => $request->attributes->get('request_id'),
                'fieldErrors' => (object) [],
            ]], 401);
        });
        $exceptions->render(function (ModelNotFoundException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json(['error' => [
                'code' => 'NOT_FOUND',
                'message' => 'The requested resource was not found.',
                'retryable' => false,
                'retryAfterSeconds' => null,
                'requestId' => $request->attributes->get('request_id'),
                'fieldErrors' => (object) [],
            ]], 404);
        });
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $status = $exception->getStatusCode();

            return response()->json(['error' => [
                'code' => match ($status) {
                    404 => 'NOT_FOUND', 409 => 'INVALID_STATE', 429 => 'RATE_LIMITED', default => 'REQUEST_FAILED'
                },
                'message' => $status === 404 ? 'The requested resource was not found.' : ($exception->getMessage() ?: 'The request could not be completed.'),
                'retryable' => in_array($status, [429, 503], true),
                'retryAfterSeconds' => $status === 429 ? 60 : null,
                'requestId' => $request->attributes->get('request_id'),
                'fieldErrors' => (object) [],
            ]], $status);
        });
    })->create();
