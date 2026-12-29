<?php

namespace MyTraceLight\Laravel\Tests;

use Mockery;
use MyTraceLight\Laravel\Integration;
use MyTraceLight\State\Scope;
use MyTraceLight\Tracing\Span;

class IntegrationMetaTagTest extends TestCase
{
    private const DANGEROUS_PAYLOAD = '</meta><script>alert("owned")</script>';

    protected function tearDown(): void
    {
        \MyTraceLight\configureScope(static function (Scope $scope): void {
            $scope->setSpan(null);
        });

        parent::tearDown();
    }

    public function testMyTraceLightTracingMetaEscapesDangerousTraceparentContent(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.traces_sample_rate' => 1.0,
        ]);

        $dangerousTraceparent = self::DANGEROUS_PAYLOAD;

        $this->setDangerousSpanValues($dangerousTraceparent, 'safe-baggage');

        $metaTag = Integration::mytracelightTracingMeta();
        $expected = sprintf(
            '<meta name="mytracelight-trace" content="%s"/>',
            htmlspecialchars($dangerousTraceparent, ENT_QUOTES, 'UTF-8')
        );

        $this->assertSame($expected, $metaTag);
        $this->assertStringContainsString('&lt;script&gt;', $metaTag);
        $this->assertStringNotContainsString('<script>', $metaTag);
    }

    public function testMyTraceLightBaggageMetaEscapesDangerousBaggageContent(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.traces_sample_rate' => 1.0,
        ]);

        $dangerousBaggage = self::DANGEROUS_PAYLOAD;

        $this->setDangerousSpanValues('safe-traceparent', $dangerousBaggage);

        $metaTag = Integration::mytracelightBaggageMeta();
        $expected = sprintf(
            '<meta name="baggage" content="%s"/>',
            htmlspecialchars($dangerousBaggage, ENT_QUOTES, 'UTF-8')
        );

        $this->assertSame($expected, $metaTag);
        $this->assertStringContainsString('&lt;script&gt;', $metaTag);
        $this->assertStringNotContainsString('<script>', $metaTag);
    }

    public function testMyTraceLightTracingMetaReturnsAWellFormedMetaTag(): void
    {
        $meta = Integration::mytracelightTracingMeta();
        
        $this->assertStringStartsWith('<meta name="mytracelight-trace" content="', $meta);
        $this->assertStringEndsWith('"/>', $meta);
    }

    public function testMyTraceLightBaggageMetaReturnsAWellFormedMetaTag(): void
    {
        $meta = Integration::mytracelightBaggageMeta();

        $this->assertStringStartsWith('<meta name="baggage" content="', $meta);
        $this->assertStringEndsWith('"/>', $meta);
    }

    private function setDangerousSpanValues(string $traceparent, string $baggage): void
    {
        $span = Mockery::mock(Span::class);
        $span->shouldReceive('toTraceparent')->andReturn($traceparent)->zeroOrMoreTimes();
        $span->shouldReceive('toBaggage')->andReturn($baggage)->zeroOrMoreTimes();

        \MyTraceLight\configureScope(static function (Scope $scope) use ($span): void {
            $scope->setSpan($span);
        });
    }
}
