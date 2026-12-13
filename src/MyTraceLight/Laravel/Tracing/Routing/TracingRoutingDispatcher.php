<?php

namespace MyTraceLight\Laravel\Tracing\Routing;

use Closure;
use Illuminate\Routing\Route;
use MyTraceLight\MyTraceLightSdk;
use MyTraceLight\Tracing\SpanContext;

abstract class TracingRoutingDispatcher
{
    /**
     * @return mixed
     */
    protected function wrapRouteDispatch(callable $dispatch, Route $route)
    {
        $parentSpan = MyTraceLightSdk::getCurrentHub()->getSpan();

        // If there is no sampled span there is no need to wrap the dispatch
        if ($parentSpan === null || !$parentSpan->getSampled()) {
            return $dispatch();
        }

        // The action name can be a Closure curiously enough... so we guard againt that here
        // @see: https://github.com/enrichoalkalas01/mytracelight-laravel/issues/917
        $action = $route->getActionName() instanceof Closure ? 'Closure' : $route->getActionName();

        $span = $parentSpan->startChild(
            SpanContext::make()
                ->setOp('http.route')
                ->setOrigin('auto.http.server')
                ->setDescription($action)
        );

        MyTraceLightSdk::getCurrentHub()->setSpan($span);

        try {
            return $dispatch();
        } finally {
            $span->finish();

            MyTraceLightSdk::getCurrentHub()->setSpan($parentSpan);
        }
    }
}
