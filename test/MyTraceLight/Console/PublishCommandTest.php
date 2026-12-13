<?php

namespace MyTraceLight\Laravel\Tests\Console;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use MyTraceLight\Laravel\Console\PublishCommand;

class PublishCommandTest extends TestCase
{
    public function testIsEnvKeySetTreatsRegexMetacharactersAsLiterals(): void
    {
        $command = new PublishCommand();

        $isEnvKeySetMethod = new ReflectionMethod($command, 'isEnvKeySet');
        if (\PHP_VERSION_ID < 80100) {
            $isEnvKeySetMethod->setAccessible(true);
        }

        $this->assertFalse((bool)$isEnvKeySetMethod->invoke(
            $command,
            'MYTRACELIGHT.*KEY',
            "MYTRACELIGHTAKEY=true\n"
        ));

        $this->assertTrue((bool)$isEnvKeySetMethod->invoke(
            $command,
            'MYTRACELIGHT.*KEY',
            "MYTRACELIGHT.*KEY=true\n"
        ));
    }

    public function testEnvKeyPatternEscapesRegexMetacharactersForReplacement(): void
    {
        $command = new PublishCommand();

        $getEnvKeyPatternMethod = new ReflectionMethod($command, 'getEnvKeyPattern');
        if (\PHP_VERSION_ID < 80100) {
            $getEnvKeyPatternMethod->setAccessible(true);
        }

        $pattern = $getEnvKeyPatternMethod->invoke($command, 'MYTRACELIGHT.*KEY');

        $updatedContents = preg_replace(
            $pattern,
            "MYTRACELIGHT.*KEY=new\n",
            "MYTRACELIGHTAKEY=old\nMYTRACELIGHT.*KEY=old\n"
        );

        $this->assertSame("MYTRACELIGHTAKEY=old\nMYTRACELIGHT.*KEY=new\n", $updatedContents);
    }
}
