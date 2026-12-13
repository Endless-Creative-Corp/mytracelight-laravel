<?php

namespace MyTraceLight\Laravel\Tests\Console;

use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Facades\Artisan;
use MyTraceLight\Client;
use MyTraceLight\Laravel\Tests\TestCase;
use MyTraceLight\Laravel\Version;
use MyTraceLight\State\Hub;
use MyTraceLight\State\HubInterface;

class AboutCommandIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists(AboutCommand::class)) {
            $this->markTestSkipped('The about command is only available in Laravel 9.0+');
        }

        parent::setUp();
    }

    public function testAboutCommandContainsExpectedData(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.release' => '1.2.3',
            'mytracelight.environment' => 'testing',
            'mytracelight.traces_sample_rate' => 0.95,
        ]);

        $expectedData = [
            'data_collection' => 'NOT SET',
            'environment' => 'testing',
            'release' => '1.2.3',
            'sample_rate_errors' => '100%',
            'sample_rate_profiling' => 'NOT SET',
            'sample_rate_performance_monitoring' => '95%',
            'send_default_pii' => 'DISABLED',
            'php_sdk_version' => Client::SDK_VERSION,
            'laravel_sdk_version' => Version::SDK_VERSION,
        ];

        $actualData = $this->runArtisanAboutAndReturnMyTraceLightData();

        foreach ($expectedData as $key => $value) {
            $this->assertArrayHasKey($key, $actualData);
            $this->assertEquals($value, $actualData[$key]);
        }
    }

    public function testAboutCommandShowsThatDataCollectionReplacesSendDefaultPii(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.send_default_pii' => true,
            'mytracelight.data_collection' => [],
        ]);

        $actualData = $this->runArtisanAboutAndReturnMyTraceLightData();

        $this->assertEquals('ENABLED', $actualData['data_collection'] ?? null);
        $this->assertEquals('IGNORED', $actualData['send_default_pii'] ?? null);
    }

    public function testAboutCommandContainsExpectedDataWithoutHubClient(): void
    {
        $this->app->bind(HubInterface::class, static function () {
            return new Hub(null);
        });

        $expectedData = [
            'enabled' => 'NOT CONFIGURED',
            'php_sdk_version' => Client::SDK_VERSION,
            'laravel_sdk_version' => Version::SDK_VERSION,
        ];

        $actualData = $this->runArtisanAboutAndReturnMyTraceLightData();

        foreach ($expectedData as $key => $value) {
            $this->assertArrayHasKey($key, $actualData);
            $this->assertEquals($value, $actualData[$key]);
        }
    }

    private function runArtisanAboutAndReturnMyTraceLightData(): array
    {
        $this->withoutMockingConsoleOutput();

        $this->artisan(AboutCommand::class, ['--json' => null]);

        $output = Artisan::output();

        // This might seem like a weird thing to do, but it's necessary to make sure that that the command didn't have any side effects on the container
        $this->refreshApplication();

        $aboutOutput = json_decode($output, true);

        $this->assertArrayHasKey('my_trace_light', $aboutOutput);

        return $aboutOutput['my_trace_light'];
    }
}
