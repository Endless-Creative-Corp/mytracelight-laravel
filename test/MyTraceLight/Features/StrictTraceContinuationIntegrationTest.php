<?php

namespace MyTraceLight\Laravel\Tests\Features;

use Illuminate\Routing\Router;
use MyTraceLight\Laravel\Tests\TestCase;

class StrictTraceContinuationIntegrationTest extends TestCase
{
    private const INCOMING_TRACE_ID = '566e3688a61d4bc888951642d6f14a19';
    private const INCOMING_PARENT_SPAN_ID = '566e3688a61d4bc8';
    private const INCOMING_MYTRACELIGHT_TRACE_HEADER = self::INCOMING_TRACE_ID . '-' . self::INCOMING_PARENT_SPAN_ID . '-1';

    private function registerRoutes(): void
    {
        $this->app['router']->group(['prefix' => 'mytracelight'], function (Router $router) {
            $router->get('/strict-trace-continuation', function () {
                return 'ok';
            });
        });
    }

    /**
     * @dataProvider strictTraceContinuationDataProvider
     */
    public function testStrictTraceContinuation(?int $orgId, bool $strictTraceContinuation, string $baggage, bool $expectedContinueTrace): void
    {
        $config = [
            'mytracelight.traces_sample_rate' => 1.0,
            'mytracelight.strict_trace_continuation' => $strictTraceContinuation,
        ];

        if ($orgId !== null) {
            $config['mytracelight.org_id'] = $orgId;
        }

        $this->resetApplicationWithConfig($config);
        $this->registerRoutes();

        $server = [
            'HTTP_MYTRACELIGHT_TRACE' => self::INCOMING_MYTRACELIGHT_TRACE_HEADER,
        ];

        if ($baggage !== '') {
            $server['HTTP_BAGGAGE'] = $baggage;
        }

        $response = $this->call('GET', '/mytracelight/strict-trace-continuation', [], [], [], $server);

        $this->assertSame(200, $response->getStatusCode());

        $transaction = $this->getLastMyTraceLightEvent();

        $this->assertNotNull($transaction);

        $traceContext = $transaction->getContexts()['trace'];

        if ($expectedContinueTrace) {
            $this->assertSame(self::INCOMING_TRACE_ID, $traceContext['trace_id']);
            $this->assertSame(self::INCOMING_PARENT_SPAN_ID, $traceContext['parent_span_id']);
        } else {
            $this->assertNotSame(self::INCOMING_TRACE_ID, $traceContext['trace_id']);
            $this->assertArrayNotHasKey('parent_span_id', $traceContext);
        }
    }

    public function testConfiguredOrgIdOverridesDsnOrgIdForStrictTraceContinuation(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.dsn' => 'http://publickey@o1.example.com/123',
            'mytracelight.org_id' => 2,
            'mytracelight.strict_trace_continuation' => true,
            'mytracelight.traces_sample_rate' => 1.0,
        ]);
        $this->registerRoutes();

        $response = $this->call('GET', '/mytracelight/strict-trace-continuation', [], [], [], [
            'HTTP_MYTRACELIGHT_TRACE' => self::INCOMING_MYTRACELIGHT_TRACE_HEADER,
            'HTTP_BAGGAGE' => 'mytracelight-org_id=2',
        ]);

        $this->assertSame(200, $response->getStatusCode());

        $transaction = $this->getLastMyTraceLightEvent();

        $this->assertNotNull($transaction);

        $traceContext = $transaction->getContexts()['trace'];

        $this->assertSame(self::INCOMING_TRACE_ID, $traceContext['trace_id']);
        $this->assertSame(self::INCOMING_PARENT_SPAN_ID, $traceContext['parent_span_id']);
    }

    public function testIncomingTraceHeadersPopulatePropagationContextWhenTracingIsDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.enable_tracing' => false,
        ]);
        $this->registerRoutes();

        $response = $this->call('GET', '/mytracelight/strict-trace-continuation', [], [], [], [
            'HTTP_MYTRACELIGHT_TRACE' => self::INCOMING_MYTRACELIGHT_TRACE_HEADER,
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertMyTraceLightTransactionCount(0);

        $propagationContext = $this->getCurrentMyTraceLightScope()->getPropagationContext();

        $this->assertSame(self::INCOMING_TRACE_ID, (string) $propagationContext->getTraceId());
        $this->assertSame(self::INCOMING_PARENT_SPAN_ID, (string) $propagationContext->getParentSpanId());
    }

    public static function strictTraceContinuationDataProvider(): \Generator
    {
        yield [1, false, 'mytracelight-org_id=1', true];
        yield [1, false, '', true];
        yield [null, false, 'mytracelight-org_id=1', true];
        yield [null, false, '', true];
        yield [2, false, 'mytracelight-org_id=1', false];
        yield [1, true, 'mytracelight-org_id=1', true];
        yield [1, true, '', false];
        yield [null, true, 'mytracelight-org_id=1', false];
        yield [null, true, '', true];
        yield [2, true, 'mytracelight-org_id=1', false];
    }
}
