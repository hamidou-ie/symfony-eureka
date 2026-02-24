<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Tests\Service;

use HamidouIe\SymfonyEureka\Service\EurekaInstanceIdProvider;
use HamidouIe\SymfonyEureka\Service\EurekaRegistrationPayloadFactory;
use HamidouIe\SymfonyEureka\Tests\Support\EurekaConfigFactory;
use PHPUnit\Framework\TestCase;

final class EurekaRegistrationPayloadFactoryTest extends TestCase
{
    public function testUsesHostNameForUrlsWhenPreferIpIsFalse(): void
    {
        $config = EurekaConfigFactory::create([
            'appName' => 'my-service',
            'preferIpAddress' => false,
            'instanceHostName' => 'host.local',
            'instanceIpAddr' => '10.0.0.10',
            'instancePort' => 8080,
        ]);

        $factory = new EurekaRegistrationPayloadFactory($config, new EurekaInstanceIdProvider($config));
        $payload = $factory->create();

        self::assertSame('http://host.local:8080/', $payload['instance']['homePageUrl']);
        self::assertSame('http://host.local:8080/info', $payload['instance']['statusPageUrl']);
        self::assertSame('http://host.local:8080/health', $payload['instance']['healthCheckUrl']);
    }

    public function testUsesIpForUrlsWhenPreferIpIsTrue(): void
    {
        $config = EurekaConfigFactory::create([
            'appName' => 'my-service',
            'preferIpAddress' => true,
            'instanceHostName' => 'ignored.local',
            'instanceIpAddr' => '10.0.0.11',
            'instancePort' => 8081,
        ]);

        $factory = new EurekaRegistrationPayloadFactory($config, new EurekaInstanceIdProvider($config));
        $payload = $factory->create();

        self::assertSame('http://10.0.0.11:8081/', $payload['instance']['homePageUrl']);
    }

    public function testComputesDefaultUrlsWhenValueIsEnvExpressionOrEmpty(): void
    {
        $config = EurekaConfigFactory::create([
            'appName' => 'my-service',
            'preferIpAddress' => false,
            'instanceHostName' => 'host.local',
            'instancePort' => 9000,
            'homePageUrl' => '%env(default::EUREKA_HOME_PAGE_URL)%',
            'statusPageUrl' => '',
            'healthCheckUrl' => null,
        ]);

        $factory = new EurekaRegistrationPayloadFactory($config, new EurekaInstanceIdProvider($config));
        $payload = $factory->create();

        self::assertSame('http://host.local:9000/', $payload['instance']['homePageUrl']);
        self::assertSame('http://host.local:9000/info', $payload['instance']['statusPageUrl']);
        self::assertSame('http://host.local:9000/health', $payload['instance']['healthCheckUrl']);
    }

    public function testDefaultsVipAddressesToLowercaseAppNameWhenEmpty(): void
    {
        $config = EurekaConfigFactory::create([
            'appName' => 'My-Service',
            'vipAddress' => '',
            'secureVipAddress' => null,
        ]);

        $factory = new EurekaRegistrationPayloadFactory($config, new EurekaInstanceIdProvider($config));
        $payload = $factory->create();

        self::assertSame('my-service', $payload['instance']['vipAddress']);
        self::assertSame('my-service', $payload['instance']['secureVipAddress']);
    }
}
