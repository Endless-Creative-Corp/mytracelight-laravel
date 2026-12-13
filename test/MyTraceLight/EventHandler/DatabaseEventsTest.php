<?php

namespace MyTraceLight\Laravel\Tests\EventHandler;

use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Mockery;
use MyTraceLight\Laravel\Tests\TestCase;

class DatabaseEventsTest extends TestCase
{
    public function testSqlQueriesAreRecordedWhenEnabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_queries' => true,
        ]);

        $this->assertTrue($this->app['config']->get('mytracelight.breadcrumbs.sql_queries'));

        $this->dispatchLaravelEvent(new QueryExecuted(
            $query = 'SELECT * FROM breadcrumbs WHERE bindings = ?;',
            ['1'],
            10,
            $this->getMockedConnection()
        ));

        $lastBreadcrumb = $this->getLastMyTraceLightBreadcrumb();

        $this->assertEquals($query, $lastBreadcrumb->getMessage());
    }

    public function testQueryExecutedListenerIsNotRegisteredWhenBreadcrumbsAndTracingAreDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_queries' => false,
            'mytracelight.tracing.sql_queries' => false,
        ]);

        $this->assertFalse($this->app['events']->hasListeners(QueryExecuted::class));
    }

    public function testQueryExecutedListenerIsRegisteredWhenOnlyBreadcrumbsAreEnabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_queries' => true,
            'mytracelight.tracing.sql_queries' => false,
        ]);

        $this->assertTrue($this->app['events']->hasListeners(QueryExecuted::class));
    }

    public function testQueryExecutedListenerIsRegisteredWhenOnlyTracingIsEnabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_queries' => false,
            'mytracelight.tracing.sql_queries' => true,
        ]);

        $this->assertTrue($this->app['events']->hasListeners(QueryExecuted::class));
    }

    public function testSqlBindingsAreRecordedWhenEnabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_bindings' => true,
        ]);

        $this->assertTrue($this->app['config']->get('mytracelight.breadcrumbs.sql_bindings'));

        $this->dispatchLaravelEvent(new QueryExecuted(
            $query = 'SELECT * FROM breadcrumbs WHERE bindings = ?;',
            $bindings = ['1'],
            10,
            $this->getMockedConnection()
        ));

        $lastBreadcrumb = $this->getLastMyTraceLightBreadcrumb();

        $this->assertEquals($query, $lastBreadcrumb->getMessage());
        $this->assertEquals($bindings, $lastBreadcrumb->getMetadata()['bindings']);
    }

    public function testSqlQueriesAreRecordedWhenDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_queries' => false,
        ]);

        $this->assertFalse($this->app['config']->get('mytracelight.breadcrumbs.sql_queries'));

        $this->dispatchLaravelEvent(new QueryExecuted(
            'SELECT * FROM breadcrumbs WHERE bindings = ?;',
            ['1'],
            10,
            $this->getMockedConnection()
        ));

        $this->assertEmpty($this->getCurrentMyTraceLightBreadcrumbs());
    }

    public function testSqlBindingsAreRecordedWhenDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_bindings' => false,
        ]);

        $this->assertFalse($this->app['config']->get('mytracelight.breadcrumbs.sql_bindings'));

        $this->dispatchLaravelEvent(new QueryExecuted(
            $query = 'SELECT * FROM breadcrumbs WHERE bindings <> ?;',
            ['1'],
            10,
            $this->getMockedConnection()
        ));

        $lastBreadcrumb = $this->getLastMyTraceLightBreadcrumb();

        $this->assertEquals($query, $lastBreadcrumb->getMessage());
        $this->assertFalse(isset($lastBreadcrumb->getMetadata()['bindings']));
    }

    public function testSqlQueryDataIsRecordedWithDataCollection(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_bindings' => false,
            'mytracelight.data_collection' => [],
        ]);

        $this->dispatchLaravelEvent(new QueryExecuted(
            'SELECT * FROM users WHERE email = :email AND password = :password;',
            ['email' => 'foo@example.com', 'password' => 'secret'],
            10,
            $this->getMockedConnection()
        ));

        $metadata = $this->getLastMyTraceLightBreadcrumb()->getMetadata();

        $this->assertSame('foo@example.com', $metadata['db.query.parameter.email']);
        $this->assertSame('[Filtered]', $metadata['db.query.parameter.password']);
        $this->assertArrayNotHasKey('bindings', $metadata);
    }

    public function testSqlQueryDataIsNotRecordedWhenDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.sql_bindings' => true,
            'mytracelight.data_collection' => [
                'database_query_data' => false,
            ],
        ]);

        $this->dispatchLaravelEvent(new QueryExecuted(
            'SELECT * FROM breadcrumbs WHERE bindings = ?;',
            ['1'],
            10,
            $this->getMockedConnection()
        ));

        $metadata = $this->getLastMyTraceLightBreadcrumb()->getMetadata();

        $this->assertArrayNotHasKey('db.query.parameter.0', $metadata);
        $this->assertArrayNotHasKey('bindings', $metadata);
    }

    private function getMockedConnection()
    {
        return Mockery::mock(Connection::class)
            ->shouldReceive('getName')->andReturn('test');
    }
}
