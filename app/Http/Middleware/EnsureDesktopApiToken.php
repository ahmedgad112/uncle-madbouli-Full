<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDesktopApiToken
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $configured = (string) config('services.desktop.token', '');

        if ($configured === '') {
            abort(Response::HTTP_SERVICE_UNAVAILABLE, 'Desktop API token is not configured.');
        }

        $provided = $request->bearerToken() ?? $request->header('X-Desktop-Token');

        if (! is_string($provided) || $provided === '' || ! hash_equals($configured, $provided)) {
            abort(Response::HTTP_UNAUTHORIZED, 'Invalid desktop API token.');
        }

        return $next($request);
    }
}
