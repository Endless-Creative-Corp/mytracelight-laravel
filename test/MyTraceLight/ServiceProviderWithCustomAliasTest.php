<?php

namespace MyTraceLight\Laravel\Tests;

use Orchestra\Testbench\TestCase;
use MyTraceLight\Laravel\Facade;
use MyTraceLight\Laravel\ServiceProvider;
use MyTraceLight\State\HubInterface;

class ServiceProviderWithCustomAliasTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('custom-mytracelight.dsn', 'http://publickey@mytracelight.dev/123');
        $app['config']->set('custom-mytracelight.error_types', E_ALL ^ E_DEPRECATED ^ E_USER_DEPRECATED);
    }

    protected function getPackageProviders($app): array
    {
        return [
            CustomMyTraceLightServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'CustomMyTraceLight' => CustomMyTraceLightFacade::class,
        ];
    }

    public function testIsBound(): void
    {
        $this->assertTrue(app()->bound('custom-mytracelight'));
        $this->assertInstanceOf(HubInterface::class, app('custom-mytracelight'));
        $this->assertSame(app('custom-mytracelight'), CustomMyTraceLightFacade::getFacadeRoot());
    }

    /**
     * @depends testIsBound
     */
    public function testEnvironment(): void
    {
        $this->assertEquals('testing', app('custom-mytracelight')->getClient()->getOptions()->getEnvironment());
    }

    /**
     * @depends testIsBound
     */
    public function testDsnWasSetFromConfig(): void
    {
        /** @var \MyTraceLight\Options $options */
        $options = app('custom-mytracelight')->getClient()->getOptions();

        $this->assertEquals('http://mytracelight.dev', $options->getDsn()->getScheme() . '://' . $options->getDsn()->getHost());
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
            app('custom-mytracelight')->getClient()->getOptions()->getErrorTypes()
        );
    }
}

class CustomMyTraceLightServiceProvider extends ServiceProvider
{
    public static $abstract = 'custom-mytracelight';
}

class CustomMyTraceLightFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'custom-mytracelight';
    }
}
