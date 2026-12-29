# MyTraceLight SDK for Laravel

Laravel integration for [MyTraceLight](https://mytracelight.my.id), built on top of the
[MyTraceLight PHP SDK](https://github.com/Endless-Creative-Corp/mytracelight-php).

## Getting Started

The installation steps below work on versions 12.x and 11.x of the Laravel framework.

### Install

Install the `mytracelight/mytracelight-laravel` package:

The packages are not published on Packagist; add the Git repositories to your
application's `composer.json` first:

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/Endless-Creative-Corp/mytracelight-php.git"},
    {"type": "vcs", "url": "https://github.com/Endless-Creative-Corp/mytracelight-laravel.git"}
]
```

```bash
composer require mytracelight/mytracelight-laravel:4.31.x-dev mytracelight/mytracelight:4.40.x-dev
```

Enable capturing unhandled exception to report to MyTraceLight by making the following change to your `bootstrap/app.php`:

```php {filename:bootstrap/app.php}
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use MyTraceLight\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        Integration::handles($exceptions);
    })->create();
```

> Alternatively, you can configure MyTraceLight as a [Laravel Log Channel](https://docs.mytracelight.my.id/platforms/php/guides/laravel/usage/#log-channels), allowing you to capture `info` and `debug` logs as well.

### Configure

Configure the MyTraceLight DSN with this command:

```shell
php artisan mytracelight:publish --dsn=___PUBLIC_DSN___
```

It creates the config file (`config/mytracelight.php`) and adds the `DSN` to your `.env` file.

```shell {filename:.env}
MYTRACELIGHT_LARAVEL_DSN=___PUBLIC_DSN___
```

### Usage

```php
use function MyTraceLight\captureException;

try {
    $this->functionThatMayFail();
} catch (\Throwable $exception) {
    captureException($exception);
}
```

To learn more about how to use the SDK [refer to our docs](https://docs.mytracelight.my.id/platforms/php/guides/laravel/).

## Resources

- [Documentation](https://docs.mytracelight.my.id)
- [Issues](https://github.com/Endless-Creative-Corp/mytracelight-laravel/issues)

## License

Licensed under the MIT license, see [`LICENSE`](LICENSE).
