<?php

/**
 * MyTraceLight Laravel SDK configuration file.
 *
 * @see https://app.mytracelight.my.id/docs
 */
return [

    // The DSN of your MyTraceLight project, it tells the SDK where to send events
    'dsn' => env('MYTRACELIGHT_LARAVEL_DSN', env('MYTRACELIGHT_DSN')),

    // Send events to a local Spotlight sidecar as well, `true` or the URL of the sidecar
    // 'spotlight' => env('MYTRACELIGHT_SPOTLIGHT', false),

    // The logger used by the SDK itself to write debug messages
    // 'logger' => MyTraceLight\Logger\DebugFileLogger::class, // By default this will log to `storage_path('logs/mytracelight.log')`

    // The release version of your application
    // Example with dynamic git hash: trim(exec('git --git-dir ' . base_path('.git') . ' log --pretty="%h" -n1 HEAD'))
    'release' => env('MYTRACELIGHT_RELEASE'),

    // When left empty or `null` the Laravel environment will be used (usually discovered from `APP_ENV` in your `.env`)
    'environment' => env('MYTRACELIGHT_ENVIRONMENT'),

    // Override the organization ID used for trace continuation checks.
    'org_id' => env('MYTRACELIGHT_ORG_ID') === null ? null : (int) env('MYTRACELIGHT_ORG_ID'),

    // The percentage of error events that is sent, between `0.0` and `1.0`
    'sample_rate' => env('MYTRACELIGHT_SAMPLE_RATE') === null ? 1.0 : (float) env('MYTRACELIGHT_SAMPLE_RATE'),

    // The percentage of transactions that is sent, between `0.0` and `1.0` (`null` disables tracing)
    'traces_sample_rate' => env('MYTRACELIGHT_TRACES_SAMPLE_RATE') === null ? null : (float) env('MYTRACELIGHT_TRACES_SAMPLE_RATE'),

    // The percentage of sampled transactions that is profiled, between `0.0` and `1.0`
    'profiles_sample_rate' => env('MYTRACELIGHT_PROFILES_SAMPLE_RATE') === null ? null : (float) env('MYTRACELIGHT_PROFILES_SAMPLE_RATE'),

    // Only continue incoming traces when the organization IDs are compatible with this SDK instance.
    'strict_trace_continuation' => env('MYTRACELIGHT_STRICT_TRACE_CONTINUATION', false),

    // Send structured logs to MyTraceLight
    'enable_logs' => env('MYTRACELIGHT_ENABLE_LOGS', false),

    // Send metrics to MyTraceLight
    'enable_metrics' => env('MYTRACELIGHT_ENABLE_METRICS', true),

    // The number of buffered logs after which they are sent, `null` sends them at the end of the request or command
    'log_flush_threshold' => env('MYTRACELIGHT_LOG_FLUSH_THRESHOLD') === null ? null : (int) env('MYTRACELIGHT_LOG_FLUSH_THRESHOLD'),

    // The minimum log level that will be sent to MyTraceLight as logs using the `mytracelight_logs` logging channel
    'logs_channel_level' => env('MYTRACELIGHT_LOG_LEVEL', env('MYTRACELIGHT_LOGS_LEVEL', env('LOG_LEVEL', 'debug'))),

    // Send information such as request headers, IP addresses and the authenticated user along with events
    'send_default_pii' => env('MYTRACELIGHT_SEND_DEFAULT_PII', false),

    // Configures which data is collected automatically, `null` keeps collecting data based on `send_default_pii`
    'data_collection' => null,

    // Exception classes that are not reported
    // 'ignore_exceptions' => [],

    // Names of transactions that are not sent
    'ignore_transactions' => [
        // Ignore Laravel's default health URL
        '/up',

        // Ignore the Laravel Horizon, Laravel Telescope and Laravel Debugbar routes
        '/^\/(horizon|telescope|_debugbar)(\/|$)/',
    ],

    // Breadcrumb specific configuration
    'breadcrumbs' => [
        // Capture Laravel logs as breadcrumbs
        'logs' => env('MYTRACELIGHT_BREADCRUMBS_LOGS_ENABLED', true),

        // Capture Laravel cache events (hits, writes etc.) as breadcrumbs
        'cache' => env('MYTRACELIGHT_BREADCRUMBS_CACHE_ENABLED', true),

        // Capture Livewire components like routes as breadcrumbs
        'livewire' => env('MYTRACELIGHT_BREADCRUMBS_LIVEWIRE_ENABLED', true),

        // Capture SQL queries as breadcrumbs
        'sql_queries' => env('MYTRACELIGHT_BREADCRUMBS_SQL_QUERIES_ENABLED', true),

        // Capture SQL query bindings (parameters) in SQL query breadcrumbs, ignored when `data_collection` is set
        // This option will be migrated to `data_collection.database_query_data` in the next major version
        'sql_bindings' => env('MYTRACELIGHT_BREADCRUMBS_SQL_BINDINGS_ENABLED', false),

        // Capture queue job information as breadcrumbs
        'queue_info' => env('MYTRACELIGHT_BREADCRUMBS_QUEUE_INFO_ENABLED', true),

        // Capture command information as breadcrumbs
        'command_info' => env('MYTRACELIGHT_BREADCRUMBS_COMMAND_JOBS_ENABLED', true),

        // Capture HTTP client request information as breadcrumbs
        'http_client_requests' => env('MYTRACELIGHT_BREADCRUMBS_HTTP_CLIENT_REQUESTS_ENABLED', true),

        // Capture send notifications as breadcrumbs
        'notifications' => env('MYTRACELIGHT_BREADCRUMBS_NOTIFICATIONS_ENABLED', true),
    ],

    // Crons monitoring specific configuration
    'crons' => [
        // Monitor every scheduled task as if `->mytracelightMonitor()` was called on it
        'monitor_scheduled_tasks' => env('MYTRACELIGHT_CRONS_MONITOR_SCHEDULED_TASKS', false),

        // Commands, job classes, task names or monitor slugs of tasks that are not monitored automatically, `*` is a wildcard
        'exclude_scheduled_tasks' => [],
    ],

    // Performance monitoring specific configuration
    'tracing' => [
        // Trace queue jobs as their own transactions (this enables tracing for queue jobs)
        'queue_job_transactions' => env('MYTRACELIGHT_TRACE_QUEUE_ENABLED', true),

        // Capture queue jobs as spans when executed on the sync driver
        'queue_jobs' => env('MYTRACELIGHT_TRACE_QUEUE_JOBS_ENABLED', true),

        // Capture SQL queries as spans
        'sql_queries' => env('MYTRACELIGHT_TRACE_SQL_QUERIES_ENABLED', true),

        // Capture SQL query bindings (parameters) in SQL query spans, ignored when `data_collection` is set
        // This option will be migrated to `data_collection.database_query_data` in the next major version
        'sql_bindings' => env('MYTRACELIGHT_TRACE_SQL_BINDINGS_ENABLED', false),

        // Capture where the SQL query originated from on the SQL query spans
        'sql_origin' => env('MYTRACELIGHT_TRACE_SQL_ORIGIN_ENABLED', true),

        // Define a threshold in milliseconds for SQL queries to resolve their origin
        'sql_origin_threshold_ms' => env('MYTRACELIGHT_TRACE_SQL_ORIGIN_THRESHOLD_MS', 100),

        // Capture views rendered as spans
        'views' => env('MYTRACELIGHT_TRACE_VIEWS_ENABLED', true),

        // Capture Livewire components as spans
        'livewire' => env('MYTRACELIGHT_TRACE_LIVEWIRE_ENABLED', true),

        // Capture HTTP client requests as spans
        'http_client_requests' => env('MYTRACELIGHT_TRACE_HTTP_CLIENT_REQUESTS_ENABLED', true),

        // Capture where the HTTP client request originated from on the HTTP client request spans
        'http_client_requests_origin' => env('MYTRACELIGHT_TRACE_HTTP_CLIENT_REQUESTS_ORIGIN_ENABLED', true),

        // Define a threshold in milliseconds for HTTP client requests to resolve their origin
        'http_client_requests_origin_threshold_ms' => env('MYTRACELIGHT_TRACE_HTTP_CLIENT_REQUESTS_ORIGIN_THRESHOLD_MS', 250),

        // Capture Laravel cache events (hits, writes etc.) as spans
        'cache' => env('MYTRACELIGHT_TRACE_CACHE_ENABLED', true),

        // Capture Redis operations as spans (this enables Redis events in Laravel)
        'redis_commands' => env('MYTRACELIGHT_TRACE_REDIS_COMMANDS', false),

        // Capture where the Redis command originated from on the Redis command spans
        'redis_origin' => env('MYTRACELIGHT_TRACE_REDIS_ORIGIN_ENABLED', true),

        // Capture send notifications as spans
        'notifications' => env('MYTRACELIGHT_TRACE_NOTIFICATIONS_ENABLED', true),

        // Enable tracing for requests without a matching route (404's)
        'missing_routes' => env('MYTRACELIGHT_TRACE_MISSING_ROUTES_ENABLED', false),

        // Configures if the performance trace should continue after the response has been sent to the user until the application terminates
        // This is required to capture any spans that are created after the response has been sent like queue jobs dispatched using `dispatch(...)->afterResponse()` for example
        'continue_after_response' => env('MYTRACELIGHT_TRACE_CONTINUE_AFTER_RESPONSE', true),

        // Capture AI agent interactions as spans (requires laravel/ai)
        'gen_ai' => env('MYTRACELIGHT_TRACE_GEN_AI_ENABLED', true),

        // Capture AI invoke_agent spans
        'gen_ai_invoke_agent' => env('MYTRACELIGHT_TRACE_GEN_AI_INVOKE_AGENT_ENABLED', true),

        // Capture AI chat spans
        'gen_ai_chat' => env('MYTRACELIGHT_TRACE_GEN_AI_CHAT_ENABLED', true),

        // Capture AI execute_tool spans
        'gen_ai_execute_tool' => env('MYTRACELIGHT_TRACE_GEN_AI_EXECUTE_TOOL_ENABLED', true),

        // Capture AI embeddings spans
        'gen_ai_embeddings' => env('MYTRACELIGHT_TRACE_GEN_AI_EMBEDDINGS_ENABLED', true),

        // Capture AI evaluate spans for classifications (requires laravel/ai 1.0+)
        'gen_ai_evaluate' => env('MYTRACELIGHT_TRACE_GEN_AI_EVALUATE_ENABLED', true),

        // Enable the tracing integrations supplied by MyTraceLight (recommended)
        'default_integrations' => env('MYTRACELIGHT_TRACE_DEFAULT_INTEGRATIONS_ENABLED', true),
    ],

    // Runtime protection, active when `MyTraceLight\Laravel\Http\RaspMiddleware` is added to your middleware
    // See `MyTraceLight\Rasp\Config` for all the options
    'rasp' => [
        // `monitor` reports attacks, `block` also rejects them, `off` turns the protection off
        // The mode is `monitor` until `MYTRACELIGHT_RASP_MODE` is set
        'mode' => env('MYTRACELIGHT_RASP_MODE', 'monitor'),

        // Set the mode of single categories, for example: ['sqli' => 'block']
        'categories' => [],

        // Paths and credentials no legitimate client uses, any request with one of them is an attack
        'decoys' => [
            'paths' => [],
            'values' => [],
        ],

        // Use the runtime protection settings of this project in MyTraceLight, both slugs are required
        'remote' => [
            'org' => env('MYTRACELIGHT_RASP_ORG'),
            'project' => env('MYTRACELIGHT_RASP_PROJECT'),
        ],
    ],

];
