<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Service;

final readonly class EurekaConfig
{
    public function __construct(
        public bool $enabled,
        public string $serverUrl,
        public string $appName,
        public int $instancePort,
        public string $instanceHostName,
        public string $instanceIpAddr,
        public bool $preferIpAddress,
        public ?string $instanceId,
        public ?string $instanceIdSuffix,
        public string $status,
        public string $overriddenStatus,
        public ?string $homePageUrl,
        public ?string $statusPageUrl,
        public ?string $healthCheckUrl,
        public ?string $vipAddress,
        public ?string $secureVipAddress,
        public int $securePort,
        public bool $securePortEnabled,
        public int $countryId,
        public int $leaseRenewalIntervalSeconds,
        public int $leaseExpirationDurationSeconds,
        public ?string $basicUser,
        public ?string $basicPassword,
    ) {
    }
}
