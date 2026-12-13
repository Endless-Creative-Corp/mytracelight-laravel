<?php

namespace MyTraceLight\Laravel\Tests;

class ServiceProviderWithEnvironmentFromConfigTest extends TestCase
{
    public function testMyTraceLightEnvironmentDefaultsToLaravelEnvironment(): void
    {
        $this->assertEquals('testing', app()->environment());
    }

    public function testEmptyMyTraceLightEnvironmentDefaultsToLaravelEnvironment(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.environment' => '',
        ]);

        $this->assertEquals('testing', $this->getMyTraceLightClientFromContainer()->getOptions()->getEnvironment());

        $this->resetApplicationWithConfig([
            'mytracelight.environment' => null,
        ]);

        $this->assertEquals('testing', $this->getMyTraceLightClientFromContainer()->getOptions()->getEnvironment());
    }

    public function testMyTraceLightEnvironmentDefaultGetsOverriddenByConfig(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.environment' => 'override_env',
        ]);

        $this->assertEquals('override_env', $this->getMyTraceLightClientFromContainer()->getOptions()->getEnvironment());
    }
}
