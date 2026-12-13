<?php

namespace MyTraceLight\Laravel\Tests\Features;

use Illuminate\Config\Repository;
use Illuminate\Support\Facades\Log;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use MyTraceLight\Laravel\Tests\TestCase;
use MyTraceLight\Severity;

class LogIntegrationTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        tap($app['config'], static function (Repository $config) {
            $config->set('logging.channels.mytracelight', [
                'driver' => 'mytracelight',
            ]);

            $config->set('logging.channels.mytracelight_error_level', [
                'driver' => 'mytracelight',
                'level' => 'error',
            ]);
        });
    }

    public function testLogChannelIsRegistered(): void
    {
        $this->expectNotToPerformAssertions();

        Log::channel('mytracelight');
    }

    /** @define-env envWithoutDsnSet */
    #[DefineEnvironment('envWithoutDsnSet')]
    public function testLogChannelIsRegisteredWithoutDsn(): void
    {
        $this->expectNotToPerformAssertions();

        Log::channel('mytracelight');
    }

    public function testLogChannelGeneratesEvents(): void
    {
        $logger = Log::channel('mytracelight');

        $logger->info('MyTraceLight Laravel info log message');

        $this->assertMyTraceLightEventCount(1);

        $event = $this->getLastMyTraceLightEvent();

        $this->assertEquals(Severity::info(), $event->getLevel());
        $this->assertEquals('MyTraceLight Laravel info log message', $event->getMessage());
    }

    public function testLogChannelGeneratesEventsOnlyForConfiguredLevel(): void
    {
        $logger = Log::channel('mytracelight_error_level');

        $logger->info('MyTraceLight Laravel info log message');
        $logger->warning('MyTraceLight Laravel warning log message');
        $logger->error('MyTraceLight Laravel error log message');

        $this->assertMyTraceLightEventCount(1);

        $event = $this->getLastMyTraceLightEvent();

        $this->assertEquals(Severity::error(), $event->getLevel());
        $this->assertEquals('MyTraceLight Laravel error log message', $event->getMessage());
    }
}
