<?php

namespace MyTraceLight\Laravel;

use MyTraceLight\State\HubInterface;

/**
 * @see \MyTraceLight\State\HubInterface
 *
 * @method static \MyTraceLight\ClientInterface|null getClient()
 * @method static \MyTraceLight\EventId|null getLastEventId()
 * @method static \MyTraceLight\State\Scope pushScope()
 * @method static bool popScope()
 * @method static void withScope(callable $callback)
 * @method static void configureScope(callable $callback)
 * @method static void bindClient(\MyTraceLight\ClientInterface $client)
 * @method static \MyTraceLight\EventId|null captureMessage(string $message, \MyTraceLight\Severity|null $level = null, \MyTraceLight\EventHint|null $hint = null)
 * @method static \MyTraceLight\EventId|null captureException(\Throwable $exception, \MyTraceLight\EventHint|null $hint = null)
 * @method static \MyTraceLight\EventId|null captureEvent(\MyTraceLight\Event $event, \MyTraceLight\EventHint|null $hint = null)
 * @method static \MyTraceLight\EventId|null captureLastError(\MyTraceLight\EventHint|null $hint = null)
 * @method static bool addBreadcrumb(\MyTraceLight\Breadcrumb $breadcrumb)
 * @method static \MyTraceLight\Integration\IntegrationInterface|null getIntegration(string $className)
 * @method static \MyTraceLight\Tracing\Transaction startTransaction(\MyTraceLight\Tracing\TransactionContext $context, array<string, mixed> $customSamplingContext = [])
 * @method static \MyTraceLight\Tracing\Transaction|null getTransaction()
 * @method static \MyTraceLight\Tracing\Span|null getSpan()
 * @method static \MyTraceLight\State\HubInterface setSpan(\MyTraceLight\Tracing\Span|null $span)
 */
class Facade extends \Illuminate\Support\Facades\Facade
{
    protected static function getFacadeAccessor()
    {
        return HubInterface::class;
    }
}
