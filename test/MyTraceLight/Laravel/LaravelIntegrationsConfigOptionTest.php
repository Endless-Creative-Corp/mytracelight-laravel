<?php

namespace MyTraceLight\Laravel\Tests\Laravel;

use Illuminate\Contracts\Container\BindingResolutionException;
use RuntimeException;
use MyTraceLight\Integration\IntegrationInterface;
use MyTraceLight\Integration\OTLPIntegration;
use MyTraceLight\Integration\ErrorListenerIntegration;
use MyTraceLight\Integration\ExceptionListenerIntegration;
use MyTraceLight\Integration\FatalErrorListenerIntegration;
use MyTraceLight\Laravel\Tests\TestCase;

class LaravelIntegrationsConfigOptionTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app->singleton('custom-mytracelight-integration', static function () {
            return new IntegrationsOptionTestIntegrationStub;
        });
    }

    public function testCustomIntegrationIsResolvedFromContainerByAlias(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.integrations' => [
                'custom-mytracelight-integration',
            ],
        ]);

        $this->assertNotNull($this->getMyTraceLightClientFromContainer()->getIntegration(IntegrationsOptionTestIntegrationStub::class));
    }

    public function testCustomIntegrationIsResolvedFromContainerByClass(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.integrations' => [
                IntegrationsOptionTestIntegrationStub::class,
            ],
        ]);

        $this->assertNotNull($this->getMyTraceLightClientFromContainer()->getIntegration(IntegrationsOptionTestIntegrationStub::class));
    }

    public function testOtlpIntegrationClassIsRegisteredFromIntegrationsConfig(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.integrations' => [
                OTLPIntegration::class,
            ],
        ]);

        $this->assertNotNull($this->getMyTraceLightClientFromContainer()->getIntegration(OTLPIntegration::class));
    }

    public function testCustomIntegrationByInstance(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.integrations' => [
                new IntegrationsOptionTestIntegrationStub,
            ],
        ]);

        $this->assertNotNull($this->getMyTraceLightClientFromContainer()->getIntegration(IntegrationsOptionTestIntegrationStub::class));
    }

    public function testCustomIntegrationThrowsExceptionIfNotResolvable(): void
    {
        $this->expectException(BindingResolutionException::class);

        $this->resetApplicationWithConfig([
            'mytracelight.integrations' => [
                'this-will-not-resolve',
            ],
        ]);
    }

    public function testIncorrectIntegrationEntryThrowsException(): void
    {
        $this->expectException(RuntimeException::class);

        $this->resetApplicationWithConfig([
            'mytracelight.integrations' => [
                static function () {
                },
            ],
        ]);
    }

    public function testDisabledIntegrationsAreNotPresent(): void
    {
        $client = $this->getMyTraceLightClientFromContainer();

        $this->assertNull($client->getIntegration(ErrorListenerIntegration::class));
        $this->assertNull($client->getIntegration(ExceptionListenerIntegration::class));
        $this->assertNull($client->getIntegration(FatalErrorListenerIntegration::class));
    }

    public function testDisabledIntegrationsAreNotPresentWithCustomIntegrations(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.integrations' => [
                new IntegrationsOptionTestIntegrationStub,
            ],
        ]);

        $client = $this->getMyTraceLightClientFromContainer();

        $this->assertNotNull($client->getIntegration(IntegrationsOptionTestIntegrationStub::class));

        $this->assertNull($client->getIntegration(ErrorListenerIntegration::class));
        $this->assertNull($client->getIntegration(ExceptionListenerIntegration::class));
        $this->assertNull($client->getIntegration(FatalErrorListenerIntegration::class));
    }
}

class IntegrationsOptionTestIntegrationStub implements IntegrationInterface
{
    public function setupOnce(): void
    {
    }
}
