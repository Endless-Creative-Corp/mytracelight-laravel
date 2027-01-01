<?php

namespace MyTraceLight\Laravel\Tests\Http;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Router;
use MyTraceLight\Laravel\Http\RaspMiddleware;
use MyTraceLight\Laravel\Tests\TestCase;
use MyTraceLight\Rasp\Detection;
use MyTraceLight\Rasp\RaspBlockedException;
use MyTraceLight\Rasp\Rasp;

class RaspMiddlewareTest extends TestCase
{
    /** @var string */
    private $cacheDir;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/mytracelight-rasp-laravel-' . bin2hex(random_bytes(6));
        $this->setupConfig = ['mytracelight.rasp.cache_dir' => $this->cacheDir];

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (glob($this->cacheDir . '/*/*') ?: [] as $file) {
            unlink($file);
        }

        foreach (array_merge(glob($this->cacheDir . '/*') ?: [], [$this->cacheDir]) as $directory) {
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    /** @param Router $router */
    protected function defineRoutes($router): void
    {
        $router->post('/echo', function (Request $request) {
            return $request->getContent();
        });

        $router->get('/orders', function (Request $request) {
            Rasp::checkSql('SELECT * FROM orders WHERE id = ' . $request->query('id'));

            return 'orders';
        });

        $router->get('/files/{path}', function (string $path) {
            return 'file';
        })->where('path', '.*')->middleware(RaspMiddleware::class);
    }

    public function testRequestIsReportedInMonitorMode(): void
    {
        $this->useMiddleware();

        $response = $this->call('POST', '/echo?q=%3Cscript%3E', [], [], [], ['CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => '203.0.113.7'], '{"name":"Conan O\'Brien"}');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('{"name":"Conan O\'Brien"}', $response->getContent());

        $events = $this->getCapturedMyTraceLightEvents();
        $this->assertCount(1, $events);

        $context = $events[0][0]->getContexts()['rasp'];
        $this->assertSame('xss.script_tag', $context['rule']);
        $this->assertSame('/echo', $context['route']);
        $this->assertSame('203.0.113.7', $context['client_ip']);
    }

    public function testRequestIsBlocked(): void
    {
        $this->useMiddleware(['mode' => 'block']);

        $response = $this->call('POST', '/echo', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{"name":"<script>"}');

        $this->assertSame(403, $response->getStatusCode());
        $requestId = $response->headers->get('X-MyTraceLight-Request-Id');
        $this->assertSame((string) $this->getCapturedMyTraceLightEvents()[0][0]->getId(), $requestId);
        $this->assertSame(
            ['error' => 'request blocked by application security policy', 'request_id' => $requestId],
            json_decode($response->getContent(), true)
        );
    }

    public function testDecoyPathWithoutRouteIsBlocked(): void
    {
        $this->useMiddleware(['mode' => 'block', 'decoys' => ['paths' => ['/internal/backup']]]);

        $this->assertSame(403, $this->get('/Internal/Backup/')->getStatusCode());
        $this->assertSame(404, $this->get('/internal/other')->getStatusCode());
        $this->assertSame('decoy.path', $this->getCapturedMyTraceLightEvents()[0][0]->getContexts()['rasp']['rule']);
    }

    public function testFormAndFileNamesAreInspected(): void
    {
        $this->useMiddleware();

        $this->call('POST', '/echo', ['a' => ['b' => '<script>']], [], [
            'doc' => UploadedFile::fake()->create('x${ifs}y.txt'),
        ], ['CONTENT_TYPE' => 'multipart/form-data; boundary=x']);

        $this->assertSame(['a[b]', 'doc.filename'], array_map(static function (array $event): string {
            return $event[0]->getContexts()['rasp']['param'];
        }, $this->getCapturedMyTraceLightEvents()));
    }

    public function testRouteParametersAreInspected(): void
    {
        $this->setRaspConfig([]);

        $this->get('/files/a/..%2f..%2fetc%2fpasswd');

        $this->assertSame('path', $this->getLastMyTraceLightEvent()->getContexts()['rasp']['param']);
        $this->assertSame('traversal.sensitive_file', $this->getLastMyTraceLightEvent()->getContexts()['rasp']['rule']);
    }

    public function testBlockedSinkBecomesABlockResponse(): void
    {
        $this->useMiddleware(['mode' => 'block', 'disabled_rules' => ['sqli.tautology']]);

        $response = $this->get('/orders?id=1%20or%201%3D1');

        $this->assertSame(403, $response->getStatusCode());
        $this->assertNotEmpty($response->headers->get('X-MyTraceLight-Request-Id'));
        $this->assertSame(200, $this->get('/orders?id=1')->getStatusCode());

        $detection = new Detection('sqli.sink_structure', '', '', '', 'sql', null);
        $this->assertFalse($this->app->make(ExceptionHandler::class)->shouldReport(new RaspBlockedException($detection)));
    }

    public function testInputsAreForgottenWhenTheRequestTerminates(): void
    {
        $this->useMiddleware(['mode' => 'block', 'disabled_rules' => ['sqli.tautology']]);
        $request = Request::create('/orders?id=1%20or%201%3D1');
        $middleware = new RaspMiddleware;
        $sql = 'SELECT * FROM orders WHERE id = 1 or 1=1';

        $response = $middleware->handle($request, static function () {
            return 'ok';
        });

        try {
            Rasp::checkSql($sql);
            $this->fail('A streamed response still needs the inputs.');
        } catch (RaspBlockedException $e) {
            $this->assertSame('ok', $response);
        }

        $middleware->terminate($request, $response);
        Rasp::checkSql($sql);
    }

    public function testInvalidConfigFallsBackToMonitorMode(): void
    {
        $this->useMiddleware(['mode' => 'blok']);

        $this->assertSame('monitor', Rasp::getAgent()->getConfig()->getCategoryMode('sqli'));
    }

    private function useMiddleware(array $config = []): void
    {
        $this->setRaspConfig($config);

        $this->app->make(Kernel::class)->pushMiddleware(RaspMiddleware::class);
    }

    private function setRaspConfig(array $config): void
    {
        $this->resetApplicationWithConfig(['mytracelight.rasp' => $config + ['cache_dir' => $this->cacheDir]]);
    }
}
