<?php

namespace MyTraceLight\Laravel\Tests;

use Illuminate\Support\Facades\Artisan;
use Orchestra\Testbench\TestCase;
use MyTraceLight\Laravel\Facade;
use MyTraceLight\Laravel\ServiceProvider;
use MyTraceLight\State\HubInterface;

class ServiceProviderTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('mytracelight.dsn', 'https://publickey@mytracelight.dev/123');
        $app['config']->set('mytracelight.error_types', E_ALL ^ E_DEPRECATED ^ E_USER_DEPRECATED);
    }

    protected function getPackageProviders($app): array
    {
        return [
            ServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'MyTraceLight' => Facade::class,
        ];
    }

    public function testIsBound(): void
    {
        $this->assertTrue(app()->bound('mytracelight'));
        $this->assertSame(app('mytracelight'), Facade::getFacadeRoot());
        $this->assertInstanceOf(HubInterface::class, app('mytracelight'));
    }

    /**
     * @depends testIsBound
     */
    public function testEnvironment(): void
    {
        $this->assertEquals('testing', app('mytracelight')->getClient()->getOptions()->getEnvironment());
    }

    /**
     * @depends testIsBound
     */
    public function testDsnWasSetFromConfig(): void
    {
        /** @var \MyTraceLight\Options $options */
        $options = app('mytracelight')->getClient()->getOptions();

        $this->assertEquals('https://mytracelight.dev', $options->getDsn()->getScheme() . '://' . $options->getDsn()->getHost());
        $this->assertEquals(123, $options->getDsn()->getProjectId());
        $this->assertEquals('publickey', $options->getDsn()->getPublicKey());
    }

    /**
     * @depends testIsBound
     */
    public function testErrorTypesWasSetFromConfig(): void
    {
        $this->assertEquals(
            E_ALL ^ E_DEPRECATED ^ E_USER_DEPRECATED,
            app('mytracelight')->getClient()->getOptions()->getErrorTypes()
        );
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
