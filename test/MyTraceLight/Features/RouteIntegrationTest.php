<?php

namespace MyTraceLight\Laravel\Tests\Features;

use Illuminate\Routing\Router;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use MyTraceLight\Laravel\Tests\TestCase;

class RouteIntegrationTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->group(['prefix' => 'mytracelight'], function (Router $router) {
            $router->get('/ok', function () {
                return 'ok';
            });

            $router->get('/abort/{code}', function (int $code) {
                abort($code);
            });
        });

        foreach (['/horizon/api/stats', '/telescope/{view?}', '/_debugbar/open', '/horizontal'] as $uri) {
            $router->get($uri, function () {
                return 'ok';
            });
        }
    }

    /**
     * @define-env envSamplingAllTransactions
     *
     * @dataProvider developmentToolRouteDataProvider
     */
    #[DefineEnvironment('envSamplingAllTransactions')]
    public function testTransactionIsDroppedForDevelopmentToolRoutesByDefault(string $uri, int $expectedTransactionCount): void
    {
        $this->get($uri)->assertOk();

        $this->assertMyTraceLightTransactionCount($expectedTransactionCount);
    }

    public static function developmentToolRouteDataProvider(): iterable
    {
        yield 'horizon' => ['/horizon/api/stats', 0];
        yield 'telescope' => ['/telescope', 0];
        yield 'debugbar' => ['/_debugbar/open', 0];
        yield 'route only sharing the start of its name' => ['/horizontal', 1];
    }

    /** @define-env envSamplingAllTransactions */
    #[DefineEnvironment('envSamplingAllTransactions')]
    public function testTransactionIsRecordedForRoute(): void
    {
        $this->get('/mytracelight/ok')->assertOk();

        $this->assertMyTraceLightTransactionCount(1);
    }

    /** @define-env envSamplingAllTransactions */
    #[DefineEnvironment('envSamplingAllTransactions')]
    public function testTransactionIsRecordedForNotFound(): void
    {
        $this->get('/mytracelight/abort/404')->assertNotFound();

        $this->assertMyTraceLightTransactionCount(1);
    }

    /** @define-env envSamplingAllTransactions */
    #[DefineEnvironment('envSamplingAllTransactions')]
    public function testTransactionIsDroppedForUndefinedRoute(): void
    {
        $this->get('/mytracelight/non-existent-route')->assertNotFound();

        $this->assertMyTraceLightTransactionCount(0);
    }
}
