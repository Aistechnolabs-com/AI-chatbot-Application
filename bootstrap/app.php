<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule) {
        // Check MOM status and send reminders/escalations every 10 minutes
        // This command handles all MOM reminders with proper tracking to prevent duplicates
        $schedule->command('meetings:check-mom-status')->everyTenMinutes();

        // Cleanup old notifications daily at 2 AM
        // Removes notifications older than 90 days and keeps only last 2000 per user
        $schedule->command('notifications:cleanup')->dailyAt('02:00');

        // Prune Telescope data older than 1 day (24 hours) to prevent excessive database growth
        $schedule->command('telescope:prune --hours=24')->daily()->onSuccess(function () {
            \Illuminate\Support\Facades\Log::info('Telescope data pruned successfully', [
                'hours' => 72,
                'timestamp' => now()->toDateTimeString()
            ]);
        });

        // Full WhatsApp group sync — reconcile group names, members, metadata daily at 3 AM
        $schedule->command('groups:full-sync --force')->dailyAt('03:00')->onSuccess(function () {
            \Illuminate\Support\Facades\Log::info('Scheduled full group sync completed', [
                'timestamp' => now()->toDateTimeString()
            ]);
        });

        // Lightweight group participant sync every 4 hours (non-forced, only groups needing attention)
        // $schedule->command('groups:full-sync')->everyFourHours()->onSuccess(function () {
        //     \Illuminate\Support\Facades\Log::info('Scheduled lightweight group sync completed', [
        //         'timestamp' => now()->toDateTimeString()
        //     ]);
        // });

    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'check.user.status' => \App\Http\Middleware\CheckUserStatus::class,
            'channel.access' => \App\Http\Middleware\ChannelAccess::class,
            'session.expiry' => \App\Http\Middleware\DetectSessionExpiry::class,
            'chat.permission' => \App\Http\Middleware\CheckChatPermission::class,
            'users.permission' => \App\Http\Middleware\CheckUserManagementPermission::class,
            'roles.permission' => \App\Http\Middleware\CheckRolesManagementPermission::class,
        ]);

        // Add global middleware to check user status on every request
        // $middleware->append(\App\Http\Middleware\CheckUserStatus::class);

        // Add session expiry detection middleware
        // $middleware->append(\App\Http\Middleware\DetectSessionExpiry::class);

        // Add automated follow-up processing middleware
        $middleware->append(\App\Http\Middleware\AutoProcessFollowUps::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Custom 403 error handling
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() === 403) {
                return response()->view('errors.403', ['exception' => $e], 403);
            }
        });

        // Custom 404 error handling
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            return response()->view('errors.404', ['exception' => $e], 404);
        });
    })->create();
