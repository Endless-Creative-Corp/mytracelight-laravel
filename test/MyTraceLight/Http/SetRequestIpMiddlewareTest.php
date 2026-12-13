<?php

namespace MyTraceLight\Laravel\Tests\Http;

use Illuminate\Http\Request;
use MyTraceLight\Laravel\Http\SetRequestIpMiddleware;
use MyTraceLight\Laravel\Tests\TestCase;

class SetRequestIpMiddlewareTest extends TestCase
{
    public function testIpAddressIsSetWhenPIIShouldBeSent(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.send_default_pii' => true,
        ]);

        $this->handleRequest();

        $this->assertSame('1.2.3.4', $this->getCurrentMyTraceLightScope()->getUser()->getIpAddress());
    }

    public function testIpAddressIsNotSetWhenPIIShouldNotBeSent(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.send_default_pii' => false,
        ]);

        $this->handleRequest();

        $this->assertNull($this->getCurrentMyTraceLightScope()->getUser());
    }

    public function testIpAddressIsSetWithDataCollectionDefaults(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.send_default_pii' => false,
            'mytracelight.data_collection' => [],
        ]);

        $this->handleRequest();

        $this->assertSame('1.2.3.4', $this->getCurrentMyTraceLightScope()->getUser()->getIpAddress());
    }

    public function testIpAddressIsNotSetWhenUserInfoIsDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.send_default_pii' => true,
            'mytracelight.data_collection' => [
                'user_info' => false,
            ],
        ]);

        $this->handleRequest();

        $this->assertNull($this->getCurrentMyTraceLightScope()->getUser());
    }

    private function handleRequest(): void
    {
        $request = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '1.2.3.4']);

        (new SetRequestIpMiddleware)->handle($request, static function () {
        });
    }
}
