<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\SearchQuery;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

use function hash;
use function max;

/**
 * Protects server-side search endpoints from burst/abusive queries across web
 * and API routes while allowing normal browsing with zero overhead.
 */
class ThrottleSearchRequests {
    public const int MAX_ATTEMPTS = 45;

    public const int DECAY_SECONDS = 60;

    /** @var list<string> */
    private const array SEARCH_KEYS = ['search', 'study_program'];

    public function handle(Request $request, Closure $next): Response {
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            return $next($request);
        }

        if (!$this->hasActiveSearchQuery($request)) {
            return $next($request);
        }

        $key = $this->resolveKey($request);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $retryAfter = max(1, RateLimiter::availableIn($key));
            $headers = [
                'Retry-After' => (string) $retryAfter,
                'X-RateLimit-Limit' => (string) self::MAX_ATTEMPTS,
                'X-RateLimit-Remaining' => '0',
            ];

            $message = 'Terlalu banyak permintaan pencarian. Silakan tunggu sebentar.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => $message], 429, $headers);
            }

            return response($message, 429, $headers);
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        $response = $next($request);
        $remaining = max(0, RateLimiter::remaining($key, self::MAX_ATTEMPTS));

        $response->headers->set('X-RateLimit-Limit', (string) self::MAX_ATTEMPTS);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        return $response;
    }

    private function hasActiveSearchQuery(Request $request): bool {
        foreach (self::SEARCH_KEYS as $key) {
            if (SearchQuery::normalize($request->query($key)) !== '') {
                return true;
            }
        }

        return false;
    }

    private function resolveKey(Request $request): string {
        $user = $request->user();
        if ($user !== null) {
            return 'search:user:' . $user->getAuthIdentifier();
        }

        $bearer = $request->bearerToken();
        if ($request->is('api/*') && $bearer !== null) {
            return 'search:api:' . hash('sha256', $bearer) . ':' . ($request->ip() ?? 'unknown');
        }

        return 'search:ip:' . ($request->ip() ?? 'unknown');
    }
}
