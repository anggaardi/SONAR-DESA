<?php

use App\Modules\Core\Http\Middleware\EnsureRole;
use App\Modules\Core\Http\Middleware\HandleInertiaRequests;
use App\Modules\Core\Http\Middleware\SetCurrentVillage;
use App\Modules\Demo\Http\Middleware\EnforceDemoUploadLimit;
use App\Modules\Pemda\Http\Middleware\BlockDemoPemdaWrites;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            EnforceDemoUploadLimit::class,
        ]);
        $middleware->alias([
            'village' => SetCurrentVillage::class,
            'role' => EnsureRole::class,
            'pemda.write' => BlockDemoPemdaWrites::class,
        ]);
        // Warga sign in with Google before Cek Spek (F11); desa and BPD use the email login form.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->routeIs('reports.check', 'reports.submitted')
            ? route('auth.google')
            : route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        $middleware->priority([
            HandlePrecognitiveRequests::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            AuthenticatesRequests::class,
            ThrottleRequests::class,
            ThrottleRequestsWithRedis::class,
            AuthenticatesSessions::class,
            SetCurrentVillage::class,
            SubstituteBindings::class,
            EnsureRole::class,
            EnforceDemoUploadLimit::class,
            Authorize::class,
        ]);
        // Caddy sits in front of php-fpm on the private compose network.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
