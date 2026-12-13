<?php

namespace MyTraceLight\Laravel\Tests\Jobs\Middleware;

use Closure;
use InvalidArgumentException;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use MyTraceLight\EventType;
use MyTraceLight\Laravel\Jobs\Middleware\MyTraceLightTracesSampleRate;
use MyTraceLight\Laravel\Tests\TestCase;
use MyTraceLight\MyTraceLightSdk;

class MyTraceLightTracesSampleRateTest extends TestCase
{
    protected function withTracingEnabled($app): void
    {
        $app['config']->set('mytracelight.traces_sample_rate', 1.0);
    }

    protected function withTracingDisabled($app): void
    {
        $app['config']->set('mytracelight.traces_sample_rate', 0.0);
    }

    public function testConstructorRejectsNegativeSampleRate(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MyTraceLightTracesSampleRate(-0.1);
    }

    public function testConstructorRejectsSampleRateGreaterThanOne(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MyTraceLightTracesSampleRate(1.1);
    }

    public function testConstructorAcceptsBoundarySampleRates(): void
    {
        $zero = new MyTraceLightTracesSampleRate(0.0);
        $one = new MyTraceLightTracesSampleRate(1.0);

        $this->assertInstanceOf(MyTraceLightTracesSampleRate::class, $zero);
        $this->assertInstanceOf(MyTraceLightTracesSampleRate::class, $one);
    }

    /**
     * @define-env withTracingEnabled
     */
    #[DefineEnvironment('withTracingEnabled')]
    public function testZeroSampleRateUnsamplesTransaction(): void
    {
        $transaction = $this->startTransaction();

        $this->assertTrue($transaction->getSampled());

        $middleware = new MyTraceLightTracesSampleRate(0.0);
        $middleware->handle(new \stdClass, $this->nextMiddleware());

        $this->assertFalse($transaction->getSampled());
    }

    /**
     * @define-env withTracingEnabled
     */
    #[DefineEnvironment('withTracingEnabled')]
    public function testFullSampleRateKeepsTransactionSampled(): void
    {
        $transaction = $this->startTransaction();

        $this->assertTrue($transaction->getSampled());

        $middleware = new MyTraceLightTracesSampleRate(1.0);
        $middleware->handle(new \stdClass, $this->nextMiddleware());

        $this->assertTrue($transaction->getSampled());
    }

    /**
     * @define-env withTracingEnabled
     */
    #[DefineEnvironment('withTracingEnabled')]
    public function testDoesNotUpsampleUnsampledTransaction(): void
    {
        $transaction = $this->startTransaction();
        $transaction->setSampled(false);

        $middleware = new MyTraceLightTracesSampleRate(1.0);
        $middleware->handle(new \stdClass, $this->nextMiddleware());

        $this->assertFalse($transaction->getSampled());
    }

    /**
     * @define-env withTracingEnabled
     */
    #[DefineEnvironment('withTracingEnabled')]
    public function testDoesNotUpsampleNullSampledTransaction(): void
    {
        $transaction = $this->startTransaction();
        $transaction->setSampled(null);

        $middleware = new MyTraceLightTracesSampleRate(1.0);
        $middleware->handle(new \stdClass, $this->nextMiddleware());

        $this->assertNull($transaction->getSampled());
    }

    public function testMiddlewareCallsNextHandler(): void
    {
        $called = false;

        $middleware = new MyTraceLightTracesSampleRate(1.0);
        $middleware->handle(new \stdClass, function () use (&$called) {
            $called = true;
        });

        $this->assertTrue($called);
    }

    public function testMiddlewareHandlesNoTransaction(): void
    {
        // No transaction started, should not throw
        $middleware = new MyTraceLightTracesSampleRate(0.5);
        $middleware->handle(new \stdClass, $this->nextMiddleware());

        // If we get here without exceptions, the test passes
        $this->assertTrue(true);
    }

    /**
     * @define-env withTracingEnabled
     */
    #[DefineEnvironment('withTracingEnabled')]
    public function testPartialSampleRateEventuallyUnsamplesTransaction(): void
    {
        // With a very low sample rate, running 100 times should produce at least some unsampled results
        $unsampledCount = 0;

        for ($i = 0; $i < 100; $i++) {
            $transaction = $this->startTransaction();

            $middleware = new MyTraceLightTracesSampleRate(0.01);
            $middleware->handle(new \stdClass, $this->nextMiddleware());

            if (!$transaction->getSampled()) {
                $unsampledCount++;
            }
        }

        // With a 1% sample rate, we expect most of the 100 runs to be unsampled
        $this->assertGreaterThan(80, $unsampledCount);
    }

    /**
     * @define-env envWithoutDsnSet
     */
    #[DefineEnvironment('envWithoutDsnSet')]
    public function testMiddlewareHandlesHubNotBound(): void
    {
        $middleware = new MyTraceLightTracesSampleRate(0.5);
        $middleware->handle(new \stdClass, $this->nextMiddleware());

        // Should not throw when HubInterface is not bound
        $this->assertTrue(true);
    }

    private function nextMiddleware(): Closure
    {
        return function () {
            // no-op
        };
    }
}
