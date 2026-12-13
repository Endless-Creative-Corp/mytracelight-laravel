<?php

namespace MyTraceLight\Laravel\Features;

use Illuminate\Support\Facades\Log;
use MyTraceLight\Laravel\LogChannel;
use MyTraceLight\Laravel\Logs\LogChannel as LogsLogChannel;

class LogIntegration extends Feature
{
    public function isApplicable(): bool
    {
        return true;
    }

    public function register(): void
    {
        Log::extend('mytracelight', function ($app, array $config) {
            return (new LogChannel($app))($config);
        });

        Log::extend('mytracelight_logs', function ($app, array $config) {
            return (new LogsLogChannel($app))($config);
        });
    }
}
