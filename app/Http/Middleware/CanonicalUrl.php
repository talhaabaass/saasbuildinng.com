<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Technical-SEO redirects for the public site (each one is a Site settings > Technical SEO toggle):
 * trailing slash, HTTPS and the preferred domain. Always 301, GET/HEAD only.
 */
class CanonicalUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }
        if ($request->is('admin', 'admin/*', 'api/*', 'up')) {
            return $next($request);
        }

        $s = Setting::map();
        $app = parse_url((string) config('app.url'));
        $host = $request->getHost();
        $scheme = $this->isSecure($request) ? 'https' : 'http';
        $path = $request->getPathInfo();
        $changed = false;

        if (($s['force_canonical_host'] ?? '0') === '1' && ! empty($app['host']) && ! $this->isLocal($app['host']) && strcasecmp($host, $app['host']) !== 0) {
            $host = $app['host'].(isset($app['port']) ? ':'.$app['port'] : '');
            $changed = true;
        }
        if (($s['force_https'] ?? '0') === '1' && $scheme === 'http' && ! $this->isLocal($request->getHost())) {
            $scheme = 'https';
            $changed = true;
        }
        if (($s['trailing_slash_redirect'] ?? '1') === '1' && $path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
            $changed = true;
        }

        if ($changed) {
            $qs = $request->getQueryString();

            return redirect()->to($scheme.'://'.$host.$path.($qs ? '?'.$qs : ''), 301);
        }

        return $next($request);
    }

    /** Also honours proxy headers so a site behind Cloudflare / nginx TLS does not loop. */
    private function isSecure(Request $request): bool
    {
        return $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https'
            || str_contains((string) $request->header('CF-Visitor'), 'https');
    }

    private function isLocal(string $host): bool
    {
        return in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local');
    }
}
