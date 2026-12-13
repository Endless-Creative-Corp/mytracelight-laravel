<?php

namespace MyTraceLight\Laravel\Tests\Features;

use Illuminate\Console\Events\CommandStarting;
use MyTraceLight\Laravel\Tests\TestCase;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\BufferedOutput;

class ConsoleIntegrationTest extends TestCase
{
    public function testCommandBreadcrumbIsRecordedWhenEnabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.command_info' => true,
        ]);

        $this->assertTrue($this->app['config']->get('mytracelight.breadcrumbs.command_info'));

        $this->dispatchCommandStartEvent();

        $lastBreadcrumb = $this->getLastMyTraceLightBreadcrumb();

        $this->assertEquals('Starting Artisan command: test:command', $lastBreadcrumb->getMessage());
        $this->assertEquals('--foo=bar', $lastBreadcrumb->getMetadata()['input']);
    }

    public function testCommandBreadcrumIsNotRecordedWhenDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.command_info' => false,
        ]);

        $this->assertFalse($this->app['config']->get('mytracelight.breadcrumbs.command_info'));

        $this->dispatchCommandStartEvent();

        $this->assertEmpty($this->getCurrentMyTraceLightBreadcrumbs());
    }

    private function dispatchCommandStartEvent(): void
    {
        $this->dispatchLaravelEvent(
            new CommandStarting(
                'test:command',
                new ArgvInput(['artisan', '--foo=bar']),
                new BufferedOutput()
            )
        );
    }
}
