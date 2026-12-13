<?php

namespace MyTraceLight\Laravel\Http;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use MyTraceLight\DataCollection\DataCollectionPolicy;
use MyTraceLight\State\HubInterface;
use MyTraceLight\State\Scope;

/**
 * This middleware enriches the MyTraceLight scope with the IP address of the request.
 * We do this ourself instead of letting the PHP SDK handle this because we want
 * the IP from the Laravel request because it takes into account trusted proxies.
 */
class SetRequestIpMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $container = Container::getInstance();

        if ($container->bound(HubInterface::class)) {
            /** @var \MyTraceLight\State\HubInterface $mytracelight */
            $mytracelight = $container->make(HubInterface::class);

            if (DataCollectionPolicy::fromHub($mytracelight)->shouldCollectUserInfo()) {
                $mytracelight->configureScope(static function (Scope $scope) use ($request): void {
                    $scope->setUser([
                        'ip_address' => $request->ip(),
                    ]);
                });
            }
        }

        return $next($request);
    }
}
