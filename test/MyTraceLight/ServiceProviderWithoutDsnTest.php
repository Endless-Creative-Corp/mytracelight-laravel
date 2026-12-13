<?php

namespace MyTraceLight\Laravel\Tests;

use Illuminate\Support\Facades\Artisan;
use MyTraceLight\Laravel\ServiceProvider;
use Illuminate\Routing\Events\RouteMatched;

class ServiceProviderWithoutDsnTest extends \Orchestra\Testbench\TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('mytracelight.dsn', null);
    }

    protected function getPackageProviders($app): array
    {
        return [
            ServiceProvider::class,
        ];
    }

    public function testIsBound(): void
    {
        $this->assertTrue(app()->bound('mytracelight'));
    }

    /**
     * @depends testIsBound
     */
    public function testDsnIsNotSet(): void
    {
        $this->assertNull(app('mytracelight')->getClient()->getOptions()->getDsn());
    }

    /**
     * @depends testIsBound
     */
    public function testDidNotRegisterEvents(): void
    {
        $this->assertEquals(false, app('events')->hasListeners(RouteMatched::class));
    }

    /**
     * @depends testIsBound
     */
    public function testArtisanCommandsAreRegistered(): void
    {
        $this->assertArrayHasKey('mytracelight:test', Artisan::all());
        $this->assertArrayHasKey('mytracelight:publish', Artisan::all());
    }
}
