<?php

use App\Http\Middleware\CanonicalUrl;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsurePermission;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use App\Models\Setting;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'perm' => EnsurePermission::class,
        ]);
        $middleware->web(append: [CanonicalUrl::class]);
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('api/*')) {
                return null;
            }

            return route('admin.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return null;
        });

        // Missing public URL: use a saved redirect if there is one, otherwise note it in the 404 monitor.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->isMethod('GET') || $request->is('api/*', 'admin', 'admin/*')) {
                return null;
            }

            try {
                $path = $request->getPathInfo();

                if ($redirect = Redirect::lookup($path)) {
                    $redirect->increment('hits');
                    $to = $redirect->to_url;
                    $qs = $request->getQueryString();
                    if ($qs && ! str_contains($to, '?')) {
                        $to .= '?'.$qs;
                    }

                    return redirect()->to($to, $redirect->status_code);
                }

                $isAsset = (bool) preg_match('/\.(css|js|map|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|eot|txt|xml|json|php|env|git)$/i', $path);
                if (! $isAsset && Setting::get('log_404', '1') === '1') {
                    NotFoundLog::record($path, $request->headers->get('referer'));
                }
            } catch (Throwable $ex) {
                // Never let the monitor break the 404 page itself.
            }

            return null;
        });
    })->create();
