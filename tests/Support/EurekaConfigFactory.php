<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Tests\Support;

use HamidouIe\SymfonyEureka\Service\EurekaConfig;

final class EurekaConfigFactory
{
    /**
     * @param array<string, mixed> $overrides
     */
    public static function create(array $overrides = []): EurekaConfig
    {
        $values = array_merge([
            'enabled' => true,
            'serverUrl' => 'http://localhost:8761/eureka',
            'appName' => 'my-service',
            'instancePort' => 8000,
            'instanceHostName' => 'my-service.local',
            'instanceIpAddr' => '127.0.0.1',
            'preferIpAddress' => false,
            'instanceId' => null,
            'instanceIdSuffix' => null,
            'status' => 'UP',
            'overriddenStatus' => 'UNKNOWN',
            'homePageUrl' => null,
            'statusPageUrl' => null,
            'healthCheckUrl' => null,
            'vipAddress' => null,
            'secureVipAddress' => null,
            'securePort' => 443,
            'securePortEnabled' => false,
            'countryId' => 1,
            'leaseRenewalIntervalSeconds' => 30,
            'leaseExpirationDurationSeconds' => 90,
            'basicUser' => null,
            'basicPassword' => null,
        ], $overrides);

        return new EurekaConfig(
            enabled: (bool) $values['enabled'],
            serverUrl: (string) $values['serverUrl'],
            appName: (string) $values['appName'],
            instancePort: (int) $values['instancePort'],
            instanceHostName: (string) $values['instanceHostName'],
            instanceIpAddr: (string) $values['instanceIpAddr'],
            preferIpAddress: (bool) $values['preferIpAddress'],
            instanceId: $values['instanceId'] === null ? null : (string) $values['instanceId'],
            instanceIdSuffix: $values['instanceIdSuffix'] === null ? null : (string) $values['instanceIdSuffix'],
            status: (string) $values['status'],
            overriddenStatus: (string) $values['overriddenStatus'],
            homePageUrl: $values['homePageUrl'] === null ? null : (string) $values['homePageUrl'],
            statusPageUrl: $values['statusPageUrl'] === null ? null : (string) $values['statusPageUrl'],
            healthCheckUrl: $values['healthCheckUrl'] === null ? null : (string) $values['healthCheckUrl'],
            vipAddress: $values['vipAddress'] === null ? null : (string) $values['vipAddress'],
            secureVipAddress: $values['secureVipAddress'] === null ? null : (string) $values['secureVipAddress'],
            securePort: (int) $values['securePort'],
            securePortEnabled: (bool) $values['securePortEnabled'],
            countryId: (int) $values['countryId'],
            leaseRenewalIntervalSeconds: (int) $values['leaseRenewalIntervalSeconds'],
            leaseExpirationDurationSeconds: (int) $values['leaseExpirationDurationSeconds'],
            basicUser: $values['basicUser'] === null ? null : (string) $values['basicUser'],
            basicPassword: $values['basicPassword'] === null ? null : (string) $values['basicPassword'],
        );
    }
}
