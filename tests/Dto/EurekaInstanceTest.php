<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Tests\Dto;

use HamidouIe\SymfonyEureka\Dto\EurekaInstance;
use PHPUnit\Framework\TestCase;

final class EurekaInstanceTest extends TestCase
{
    public function testFromEurekaArrayParsesPortAndEnabledFlag(): void
    {
        $instance = EurekaInstance::fromEurekaArray([
            'instanceId' => 'id-1',
            'hostName' => 'host',
            'ipAddr' => '127.0.0.1',
            'port' => [
                '$' => '8080',
                '@enabled' => 'true',
            ],
            'homePageUrl' => 'http://host:8080/',
            'statusPageUrl' => 'http://host:8080/info',
            'healthCheckUrl' => 'http://host:8080/health',
            'status' => 'UP',
        ]);

        self::assertSame('id-1', $instance->instanceId);
        self::assertSame('host', $instance->hostName);
        self::assertSame('127.0.0.1', $instance->ipAddr);
        self::assertSame(8080, $instance->port);
        self::assertTrue($instance->portEnabled);
        self::assertSame('http://host:8080/', $instance->homePageUrl);
        self::assertSame('UP', $instance->status);
    }

    public function testFromEurekaArrayHandlesMissingPort(): void
    {
        $instance = EurekaInstance::fromEurekaArray([
            'instanceId' => 'id-2',
        ]);

        self::assertSame('id-2', $instance->instanceId);
        self::assertNull($instance->port);
        self::assertNull($instance->portEnabled);
    }

    public function testFromEurekaArrayParsesEnabledFlagAsBooleanOrNull(): void
    {
        $trueInstance = EurekaInstance::fromEurekaArray([
            'port' => ['@enabled' => '1', '$' => 80],
        ]);
        $falseInstance = EurekaInstance::fromEurekaArray([
            'port' => ['@enabled' => 'false', '$' => 80],
        ]);
        $nullInstance = EurekaInstance::fromEurekaArray([
            'port' => ['@enabled' => 'not-a-bool', '$' => 80],
        ]);

        self::assertTrue($trueInstance->portEnabled);
        self::assertFalse($falseInstance->portEnabled);
        self::assertNull($nullInstance->portEnabled);
    }
}
