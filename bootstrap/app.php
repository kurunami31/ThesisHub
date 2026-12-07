<?php

use App\Console\Commands\BackupDatabase;
use App\Console\Commands\RestoreDatabase;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\QueryMonitor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ShareThemePreference;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // First-party browser requests (same origin, session cookie) must reach
        // the API routes as the signed-in user; otherwise the review queue's
        // polling call to /api/queue/status returns 401. Bearer tokens for
        // external clients keep working unchanged.
        $middleware->statefulApi();

        // Security headers on every response
        $middleware->append(SecurityHeaders::class);

        // Behind a reverse proxy, trust its forwarded scheme/host so generated
        // URLs are https and the secure session cookie is actually sent.
        // Empty by default; set APP_TRUSTED_PROXIES="*" or a comma list.
        $trustedProxies = env('APP_TRUSTED_PROXIES');

        if (filled($trustedProxies)) {
            $middleware->trustProxies(at: $trustedProxies === '*' ? '*' : explode(',', (string) $trustedProxies));
        }

        // Hand the persisted theme cookie to the inline first-paint script.
        $middleware->web(append: [ShareThemePreference::class]);

        // Query monitoring in local development
        if (env('APP_ENV') === 'local' && env('APP_DEBUG') === 'true') {
            $middleware->append(QueryMonitor::class);
        }

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Daily backup at 02:30 using the admin connection (has DDL rights)
        $schedule->command(BackupDatabase::class, [
            '--connection' => 'mysql_admin',
        ])->dailyAt('02:30')
            ->description('Daily database backup (compressed)')
            ->onFailure(function () {
                // Could notify via log, email, or webhook here
                logger()->error('Scheduled backup failed');
            });

        // Weekly cleanup: keep only last 14 backups
        $schedule->call(function (): void {
            $dir = storage_path('app/backups');
            $files = glob($dir.'/thesishub_*.sql.gz');
            usort($files, 'filemtime');
            while (count($files) > 14) {
                unlink(array_shift($files));
            }
        })->weekly()->mondays()->at('03:00')
            ->description('Prune backups older than 14 days');
    })
    ->withCommands([
        BackupDatabase::class,
        RestoreDatabase::class,
    ])->create();
