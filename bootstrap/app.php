<?php

use App\Http\Middleware\EnsureProfileComplete;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Dokploy's Traefik terminates HTTPS; trust it so URLs, cookies and redirects use https
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'profile.complete' => EnsureProfileComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your uploaded files exceed the maximum allowed size. Please upload smaller files or check PHP post_max_size and upload_max_filesize settings.',
                ], Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
            }

            return back()
                ->withInput()
                ->with('error', 'Your uploaded files exceed the maximum allowed size. Please choose smaller files and try again.');
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $retryAfter = $e->getHeaders()['Retry-After'] ?? null;
            $message = $retryAfter
                ? "Too many attempts. Please wait {$retryAfter} seconds and try again."
                : 'Too many attempts. Please wait a moment and try again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS);
            }

            return back()
                ->withInput()
                ->with('error', $message);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === Response::HTTP_PAGE_EXPIRED && ! $request->expectsJson()) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'Your session expired. Please review your entry and submit again.');
            }

            return null;
        });
    })->create();