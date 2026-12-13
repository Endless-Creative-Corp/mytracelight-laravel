<?php

declare(strict_types=1);

namespace MyTraceLight\Laravel\Tests\Features;

use MyTraceLight\Integration\OTLPIntegration;
use MyTraceLight\Laravel\Tests\TestCase;

use function MyTraceLight\getOtlpTracesEndpointUrl;

class OtlpTracesEndpointUrlTest extends TestCase
{
    /** @param \Illuminate\Foundation\Application $app */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('mytracelight.integrations', [
            OTLPIntegration::class,
        ]);
    }

    protected function defineRoutes($router): void
    {
        $router->get('/mytracelight-test/otlp-traces-endpoint-url', function () {
            return response()->json([
                'url' => getOtlpTracesEndpointUrl(),
            ]);
        });
    }

    public function testReturnsDsnDerivedOtlpTracesEndpointUrlDuringHttpRequest(): void
    {
        $dsn = $this->getMyTraceLightClientFromContainer()->getOptions()->getDsn();
        $this->assertNotNull($dsn);
        $this->assertNotNull($this->getMyTraceLightClientFromContainer()->getIntegration(OTLPIntegration::class));

        $response = $this->get('/mytracelight-test/otlp-traces-endpoint-url');

        $response->assertOk();
        $response->assertJson([
            'url' => $dsn->getOtlpTracesEndpointUrl(),
        ]);
    }
}
