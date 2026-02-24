<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Tests\Service;

use HamidouIe\SymfonyEureka\Service\EurekaInstanceIdProvider;
use HamidouIe\SymfonyEureka\Tests\Support\EurekaConfigFactory;
use PHPUnit\Framework\TestCase;

final class EurekaInstanceIdProviderTest extends TestCase
{
    public function testReturnsExplicitInstanceIdWhenProvided(): void
    {
        $config = EurekaConfigFactory::create([
            'instanceId' => 'explicit-id',
            'preferIpAddress' => true,
            'instanceIpAddr' => '10.0.0.1',
            'instanceHostName' => 'host.local',
        ]);

        $provider = new EurekaInstanceIdProvider($config);

        self::assertSame('explicit-id', $provider->getInstanceId());
    }

    public function testBuildsInstanceIdWithHostNameAndPortSuffixByDefault(): void
    {
        $config = EurekaConfigFactory::create([
            'appName' => 'app',
            'preferIpAddress' => false,
            'instanceHostName' => 'host.local',
            'instancePort' => 8001,
            'instanceIdSuffix' => null,
        ]);

        $provider = new EurekaInstanceIdProvider($config);

        self::assertSame('host.local:app:8001', $provider->getInstanceId());
    }

    public function testBuildsInstanceIdUsingIpWhenPreferIpIsTrue(): void
    {
        $config = EurekaConfigFactory::create([
            'appName' => 'app',
            'preferIpAddress' => true,
            'instanceIpAddr' => '10.0.0.2',
            'instanceHostName' => 'ignored.local',
            'instancePort' => 8002,
        ]);

        $provider = new EurekaInstanceIdProvider($config);

        self::assertSame('10.0.0.2:app:8002', $provider->getInstanceId());
    }

    public function testUsesCustomSuffixWhenProvided(): void
    {
        $config = EurekaConfigFactory::create([
            'appName' => 'app',
            'preferIpAddress' => false,
            'instanceHostName' => 'host.local',
            'instancePort' => 8003,
            'instanceIdSuffix' => 'blue',
        ]);

        $provider = new EurekaInstanceIdProvider($config);

        self::assertSame('host.local:app:blue', $provider->getInstanceId());
    }
}
