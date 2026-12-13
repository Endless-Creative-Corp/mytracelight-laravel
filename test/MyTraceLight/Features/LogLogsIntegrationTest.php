<?php

namespace MyTraceLight\Features;

use Illuminate\Config\Repository;
use Illuminate\Support\Facades\Log;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use MyTraceLight\Laravel\Tests\TestCase;
use MyTraceLight\EventType;
use MyTraceLight\Logs\LogLevel;
use function MyTraceLight\logger;

class LogLogsIntegrationTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        tap($app['config'], static function (Repository $config) {
            $config->set('mytracelight.enable_logs', true);

            $config->set('logging.channels.mytracelight_logs', [
                'driver' => 'mytracelight_logs',
            ]);

            $config->set('logging.channels.mytracelight_logs_error_level', [
                'driver' => 'mytracelight_logs',
                'level' => 'error',
            ]);
        });
    }

    public function testLogChannelIsRegistered(): void
    {
        $this->expectNotToPerformAssertions();

        Log::channel('mytracelight_logs');
    }

    /** @define-env envWithoutDsnSet */
    #[DefineEnvironment('envWithoutDsnSet')]
    public function testLogChannelIsRegisteredWithoutDsn(): void
    {
        $this->expectNotToPerformAssertions();

        Log::channel('mytracelight_logs');
    }

    public function testLogChannelGeneratesLogs(): void
    {
        $logger = Log::channel('mytracelight_logs');

        $logger->info('MyTraceLight Laravel info log message');

        $logs = $this->getAndFlushCapturedLogs();

        $this->assertCount(1, $logs);

        $log = $logs[0];

        $this->assertEquals(LogLevel::info(), $log->getLevel());
        $this->assertEquals('MyTraceLight Laravel info log message', $log->getBody());
    }

    public function testLogChannelGeneratesLogsOnlyForConfiguredLevel(): void
    {
        $logger = Log::channel('mytracelight_logs_error_level');

        $logger->info('MyTraceLight Laravel info log message');
        $logger->warning('MyTraceLight Laravel warning log message');
        $logger->error('MyTraceLight Laravel error log message');

        $logs = $this->getAndFlushCapturedLogs();

        $this->assertCount(1, $logs);

        $log = $logs[0];

        $this->assertEquals(LogLevel::error(), $log->getLevel());
        $this->assertEquals('MyTraceLight Laravel error log message', $log->getBody());
    }

    public function testLogChannelCapturesExceptions(): void
    {
        $logger = Log::channel('mytracelight_logs');

        $logger->error('MyTraceLight Laravel error log message', ['exception' => new \Exception('Test exception')]);

        $logs = $this->getAndFlushCapturedLogs();

        $this->assertCount(1, $logs);

        $log = $logs[0];

        $this->assertEquals(LogLevel::error(), $log->getLevel());
        $this->assertEquals('MyTraceLight Laravel error log message', $log->getBody());
        $this->assertNull($log->attributes()->get('exception'));
    }

    public function testLogChannelFlushesImmediatelyWhenThresholdIsReached(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.log_flush_threshold' => 2,
        ]);

        $logger = Log::channel('mytracelight_logs');

        $logger->warning('MyTraceLight Laravel warning log message');
        $logger->error('MyTraceLight Laravel error log message');

        $this->assertCount(0, logger()->aggregator()->all());

        $logEvents = array_values(array_filter($this->getCapturedMyTraceLightEvents(), static function (array $event): bool {
            return $event[0]->getType() === EventType::logs();
        }));

        $this->assertCount(1, $logEvents);
        $this->assertCount(2, $logEvents[0][0]->getLogs());
        $this->assertEquals('MyTraceLight Laravel warning log message', $logEvents[0][0]->getLogs()[0]->getBody());
        $this->assertEquals('MyTraceLight Laravel error log message', $logEvents[0][0]->getLogs()[1]->getBody());
    }

    public function testLogChannelDoesNotFlushImmediatelyWhenThresholdIsNull(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.log_flush_threshold' => null,
        ]);

        $logger = Log::channel('mytracelight_logs');

        $logger->warning('MyTraceLight Laravel warning log message');
        $logger->error('MyTraceLight Laravel error log message');

        $bufferedLogs = logger()->aggregator()->all();

        $this->assertCount(2, $bufferedLogs);

        $logEvents = array_values(array_filter($this->getCapturedMyTraceLightEvents(), static function (array $event): bool {
            return $event[0]->getType() === EventType::logs();
        }));

        $this->assertCount(0, $logEvents);

        logger()->aggregator()->flush();
    }

    public function testLogChannelAddsContextAsAttributes(): void
    {
        $logger = Log::channel('mytracelight_logs');

        $logger->info('MyTraceLight Laravel info log message', [
            'foo' => 'bar',
        ]);

        $logs = $this->getAndFlushCapturedLogs();

        $this->assertCount(1, $logs);

        $log = $logs[0];

        $this->assertEquals('bar', $log->attributes()->get('foo')->getValue());
    }

    /** @return \MyTraceLight\Logs\Log[] */
    private function getAndFlushCapturedLogs(): array
    {
        $logs = logger()->aggregator()->all();

        logger()->aggregator()->flush();

        return $logs;
    }
}
