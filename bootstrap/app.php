<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function ($schedule): void {
        $schedule->command('ledgermatch:process-reminders')->dailyAt('08:00');
        $schedule->command('ledgermatch:process-subscriptions')->dailyAt('00:05')->timezone('Asia/Karachi');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
        ]);
        $middleware->appendToGroup('web', [
            \App\Http\Middleware\SyncSubscriptionLifecycle::class,
        ]);
        $middleware->alias([
            'business' => \App\Http\Middleware\EnsureBusinessUser::class,
            'superadmin.auth' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'retailer.auth' => \App\Http\Middleware\EnsureRetailer::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
