<?php

use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\UploadRedirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class, UploadRedirect::class]);
        $middleware->alias(['role' => EnsureRole::class, 'ready' => EnsureAccountReady::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
        // Isi formulir yang peka tidak pernah disimpan kembali ke sesi.
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'code', 'token']);
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'Berkas terlalu besar untuk server, jadi belum ada yang terkirim. Perkecil berkasnya lalu coba lagi.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'reason' => 'too_large', 'message' => $message], 413)
                : redirect()->back()->with('error', $message);
        });
    })->create();
