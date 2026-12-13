<?php

namespace MyTraceLight\Laravel\Features\Concerns;

use MyTraceLight\MyTraceLightSdk;
use MyTraceLight\Tracing\Span;

trait WorksWithSpans
{
    protected function getParentSpanIfSampled(): ?Span
    {
        $parentSpan = MyTraceLightSdk::getCurrentHub()->getSpan();

        // If the span is not available or not sampled we don't need to do anything
        if ($parentSpan === null || !$parentSpan->getSampled()) {
            return null;
        }

        return $parentSpan;
    }

    /** @param callable(Span $parentSpan): void $callback */
    protected function withParentSpanIfSampled(callable $callback): void
    {
        $parentSpan = $this->getParentSpanIfSampled();

        if ($parentSpan === null) {
            return;
        }

        $callback($parentSpan);
    }
}
