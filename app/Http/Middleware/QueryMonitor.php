<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Log slow queries in local development.
 *
 * Only active when APP_DEBUG=true and APP_ENV=local. Captures queries
 * exceeding the threshold (default 500ms) with their bindings and
 * execution time.
 */
class QueryMonitor
{
    public function handle(Request $request, Closure $next): Response
    {
        // Environment check is done at bootstrap time; this middleware
        // is only registered when APP_ENV=local and APP_DEBUG=true.

        $threshold = (int) config('database.slow_query_threshold', 500); // ms

        // Enable query logging for this request
        DB::enableQueryLog();

        $start = microtime(true);
        $response = $next($request);
        $duration = (microtime(true) - $start) * 1000;

        $queries = DB::getQueryLog();

        foreach ($queries as $query) {
            $time = $query['time'] ?? 0;

            if ($time > $threshold) {
                Log::warning('Slow query detected', [
                    'sql' => $query['query'],
                    'bindings' => $query['bindings'],
                    'time_ms' => $time,
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                ]);
            }
        }

        // Log total request time if slow
        if ($duration > 2000) {
            Log::warning('Slow request', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'duration_ms' => round($duration, 2),
                'query_count' => count($queries),
            ]);
        }

        return $response;
    }
}
