<?php

use App\Http\Middleware\CancelOverdueOrders;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SignOutInactiveAccounts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/*
|--------------------------------------------------------------------------
| PENGATURAN UTAMA APLIKASI
|--------------------------------------------------------------------------
|
| 1. withRouting    : file-file daftar alamat (routes)
| 2. withMiddleware : penjaga yang berjalan di setiap halaman
| 3. withExceptions : tampilan halaman error (403, 404, 419, 500, 503)
|
*/

return Application::configure(basePath: dirname(__DIR__))
    // 1. ROUTES: routes/web.php, ditambah routes/admin.php dengan awalan /admin.
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    // 2. MIDDLEWARE
    ->withMiddleware(function (Middleware $middleware): void {
        // Dijalankan berurutan di SETIAP halaman web.
        $middleware->web(append: [
            HandleInertiaRequests::class,
            SignOutInactiveAccounts::class,
            CancelOverdueOrders::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Proxy yang dipercaya memberi tahu apakah pengunjung memakai https.
        //  - Di laptop: hanya tunnel HTTPS yang berjalan di laptop ini sendiri.
        //  - Di hosting (Render): semua pengunjung masuk lewat proxy milik
        //    Render, jadi pasang TRUSTED_PROXIES=* di pengaturan Render.
        //    Nilai ini dibaca dari environment server, bukan dari file .env.
        $middleware->trustProxies(
            at: getenv('TRUSTED_PROXIES') === '*' ? '*' : ['127.0.0.1', '::1'],
        );

        // Belum login tapi membuka halaman yang wajib login → ke halaman login.
        $middleware->redirectGuestsTo(fn (): string => route('login'));

        // Sudah login tapi membuka halaman khusus tamu (misalnya /login) → ke halaman perannya.
        $middleware->redirectUsersTo(
            fn (Request $request): string => route($request->user()?->role->homeRoute() ?? 'home'),
        );

        // Nama pendek "role" untuk dipakai di routes: ->middleware('role:OWNER').
        $middleware->alias(['role' => EnsureUserHasRole::class]);
    })
    // 3. HALAMAN ERROR
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Error 403, 404, 419 (dan 500, 503 di mode produksi) ditampilkan dengan
        // halaman error buatan sendiri (resources/js/pages/error.tsx). Saat
        // APP_DEBUG=true, error 500 tetap memakai halaman Laravel supaya
        // detail errornya bisa dibaca.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();
            $handled = in_array($status, config('app.debug') ? [403, 404, 419] : [403, 404, 419, 500, 503], true);

            if (! $handled || ($request->expectsJson() && ! $request->header('X-Inertia'))) {
                return $response;
            }

            return Inertia::render('error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
