<?php

namespace MyTraceLight\Laravel\Tests;

use MyTraceLight\Tracing\Transaction;
use Illuminate\Config\Repository;
use MyTraceLight\Tracing\TransactionContext;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Application;
use ReflectionMethod;
use MyTraceLight\Breadcrumb;
use MyTraceLight\ClientInterface;
use MyTraceLight\Event;
use MyTraceLight\EventHint;
use MyTraceLight\EventType;
use MyTraceLight\State\Scope;
use ReflectionProperty;
use MyTraceLight\Laravel\Tracing;
use MyTraceLight\State\HubInterface;
use MyTraceLight\Laravel\ServiceProvider;
use Orchestra\Testbench\TestCase as LaravelTestCase;

abstract class TestCase extends LaravelTestCase
{
    private static $hasSetupGlobalEventProcessor = false;

    protected $loadEnvironmentVariables = false;

    protected $setupConfig = [
        // Set config here before refreshing the app to set it in the container before MyTraceLight is loaded
        // or use the `$this->resetApplicationWithConfig([ /* config */ ]);` helper method
    ];

    protected $defaultSetupConfig = [];

    /** @var array<int, array{0: Event, 1: EventHint|null}> */
    protected static $lastMyTraceLightEvents = [];

    /** @param Application $app */
    protected function defineEnvironment($app): void
    {
        self::$lastMyTraceLightEvents = [];

        $this->setupGlobalEventProcessor();

        tap($app['config'], function (Repository $config) {
            // This key has no meaning, it's just a randomly generated one but it's required for the app to boot properly
            $config->set('app.key', 'base64:JfXL2QpYC1+szaw+CdT6SHXG8zjdTkKM/ctPWoTWbXU=');

            $config->set('mytracelight.before_send', static function (Event $event, ?EventHint $hint) {
                self::$lastMyTraceLightEvents[] = [$event, $hint];

                return null;
            });

            $config->set('mytracelight.before_send_transaction', static function (Event $event, ?EventHint $hint) {
                self::$lastMyTraceLightEvents[] = [$event, $hint];

                return null;
            });

            if ($config->get('mytracelight_test.override_dsn') !== true) {
                $config->set('mytracelight.dsn', 'https://publickey@mytracelight.dev/123');
            }

            foreach ($this->defaultSetupConfig as $key => $value) {
                $config->set($key, $value);
            }

            foreach ($this->setupConfig as $key => $value) {
                $config->set($key, $value);
            }
        });

        $app->extend(ExceptionHandler::class, function (ExceptionHandler $handler) {
            return new TestCaseExceptionHandler($handler);
        });
    }

    /** @param Application $app */
    protected function envWithoutDsnSet($app): void
    {
        $app['config']->set('mytracelight.dsn', null);
        $app['config']->set('mytracelight_test.override_dsn', true);
    }

    /** @param Application $app */
    protected function envSamplingAllTransactions($app): void
    {
        $app['config']->set('mytracelight.traces_sample_rate', 1.0);
    }

    protected function getPackageProviders($app): array
    {
        return [
            ServiceProvider::class,
            Tracing\ServiceProvider::class,
        ];
    }

    protected function resetApplicationWithConfig(array $config): void
    {
        $this->setupConfig = $config;

        $this->refreshApplication();
    }

    protected function dispatchLaravelEvent($event, array $payload = []): void
    {
        $this->app['events']->dispatch($event, $payload);
    }

    protected function getMyTraceLightHubFromContainer(): HubInterface
    {
        return $this->app->make('mytracelight');
    }

    protected function getMyTraceLightClientFromContainer(): ClientInterface
    {
        return $this->getMyTraceLightHubFromContainer()->getClient();
    }

    protected function getCurrentMyTraceLightScope(): Scope
    {
        $hub = $this->getMyTraceLightHubFromContainer();

        $method = new ReflectionMethod($hub, 'getScope');
        if (\PHP_VERSION_ID < 80100)
        {
            // This method is no-op starting from PHP 8.1; see also https://wiki.php.net/rfc/deprecations_php_8_5#deprecate_reflectionsetaccessible
            $method->setAccessible(true);
        }

        return $method->invoke($hub);
    }

    /** @return array<array-key, \MyTraceLight\Breadcrumb> */
    protected function getCurrentMyTraceLightBreadcrumbs(): array
    {
        $scope = $this->getCurrentMyTraceLightScope();

        $property = new ReflectionProperty($scope, 'breadcrumbs');
        if (\PHP_VERSION_ID < 80100)
        {
            // This method is no-op starting from PHP 8.1; see also https://wiki.php.net/rfc/deprecations_php_8_5#deprecate_reflectionsetaccessible
            $property->setAccessible(true);
        }

        return $property->getValue($scope);
    }

    protected function getLastMyTraceLightBreadcrumb(): ?Breadcrumb
    {
        $breadcrumbs = $this->getCurrentMyTraceLightBreadcrumbs();

        if (empty($breadcrumbs)) {
            return null;
        }

        return end($breadcrumbs);
    }

    protected function getLastMyTraceLightEvent(): ?Event
    {
        if (empty(self::$lastMyTraceLightEvents)) {
            return null;
        }

        return end(self::$lastMyTraceLightEvents)[0];
    }

    protected function getLastEventMyTraceLightHint(): ?EventHint
    {
        if (empty(self::$lastMyTraceLightEvents)) {
            return null;
        }

        return end(self::$lastMyTraceLightEvents)[1];
    }

    /** @return array<int, array{0: Event, 1: EventHint|null}> */
    protected function getCapturedMyTraceLightEvents(): array
    {
        return self::$lastMyTraceLightEvents;
    }

    protected function assertMyTraceLightEventCount(int $count): void
    {
        $this->assertCount($count, array_filter(self::$lastMyTraceLightEvents, static function (array $event) {
            return $event[0]->getType() === EventType::event();
        }));
    }

    protected function assertMyTraceLightCheckInCount(int $count): void
    {
        $this->assertCount($count, array_filter(self::$lastMyTraceLightEvents, static function (array $event) {
            return $event[0]->getType() === EventType::checkIn();
        }));
    }

    protected function assertMyTraceLightTransactionCount(int $count): void
    {
        $this->assertCount($count, array_filter(self::$lastMyTraceLightEvents, static function (array $event) {
            return $event[0]->getType() === EventType::transaction();
        }));
    }

    protected function startTransaction(): Transaction
    {
        $hub = $this->getMyTraceLightHubFromContainer();

        $transaction = $hub->startTransaction(new TransactionContext);
        $transaction->initSpanRecorder();
        $transaction->setSampled(true);

        $this->getCurrentMyTraceLightScope()->setSpan($transaction);

        return $transaction;
    }

    private function setupGlobalEventProcessor(): void
    {
        if (self::$hasSetupGlobalEventProcessor) {
            return;
        }

        Scope::addGlobalEventProcessor(static function (Event $event, ?EventHint $hint) {
            // Regular events and transactions are handled by the `before_send` and `before_send_transaction` callbacks
            if (in_array($event->getType(), [EventType::event(), EventType::transaction()], true)) {
                return $event;
            }

            self::$lastMyTraceLightEvents[] = [$event, $hint];

            return null;
        });

        self::$hasSetupGlobalEventProcessor = true;
    }
}
