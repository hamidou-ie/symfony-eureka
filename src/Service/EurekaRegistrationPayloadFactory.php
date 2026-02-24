<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Service;

final readonly class EurekaRegistrationPayloadFactory
{
    public function __construct(
        private EurekaConfig $config,
        private EurekaInstanceIdProvider $instanceIdProvider,
    ) {
    }

    /**
     * @return array{instance: array<string, mixed>}
     */
    public function create(): array
    {
        $appName = strtoupper($this->config->appName);

        $hostForUrls = $this->config->preferIpAddress
            ? $this->config->instanceIpAddr
            : $this->config->instanceHostName;

        $baseUrl = sprintf('http://%s:%d', $hostForUrls, $this->config->instancePort);

        $homePageUrl = $this->config->homePageUrl;
        if ($homePageUrl === null || $homePageUrl === '' || str_starts_with($homePageUrl, '%env(')) {
            $homePageUrl = $baseUrl . '/';
        }

        $statusPageUrl = $this->config->statusPageUrl;
        if ($statusPageUrl === null || $statusPageUrl === '' || str_starts_with($statusPageUrl, '%env(')) {
            $statusPageUrl = $baseUrl . '/info';
        }

        $healthCheckUrl = $this->config->healthCheckUrl;
        if ($healthCheckUrl === null || $healthCheckUrl === '' || str_starts_with($healthCheckUrl, '%env(')) {
            $healthCheckUrl = $baseUrl . '/health';
        }

        $vipAddress = $this->config->vipAddress;
        if ($vipAddress === null || $vipAddress === '' || str_starts_with($vipAddress, '%env(')) {
            $vipAddress = strtolower($appName);
        }

        $secureVipAddress = $this->config->secureVipAddress;
        if ($secureVipAddress === null || $secureVipAddress === '' || str_starts_with($secureVipAddress, '%env(')) {
            $secureVipAddress = strtolower($appName);
        }

        return [
            'instance' => [
                'instanceId' => $this->instanceIdProvider->getInstanceId(),
                'hostName' => $hostForUrls,
                'app' => $appName,
                'ipAddr' => $this->config->instanceIpAddr,
                'status' => $this->config->status,
                'overriddenstatus' => $this->config->overriddenStatus,
                'port' => [
                    '$' => $this->config->instancePort,
                    '@enabled' => 'true',
                ],
                'securePort' => [
                    '$' => $this->config->securePort,
                    '@enabled' => $this->config->securePortEnabled ? 'true' : 'false',
                ],
                'countryId' => (string) $this->config->countryId,
                'homePageUrl' => $homePageUrl,
                'statusPageUrl' => $statusPageUrl,
                'healthCheckUrl' => $healthCheckUrl,
                'vipAddress' => $vipAddress,
                'secureVipAddress' => $secureVipAddress,
                'dataCenterInfo' => [
                    '@class' => 'com.netflix.appinfo.InstanceInfo$DefaultDataCenterInfo',
                    'name' => 'MyOwn',
                ],
                'leaseInfo' => [
                    'renewalIntervalInSecs' => $this->config->leaseRenewalIntervalSeconds,
                    'durationInSecs' => $this->config->leaseExpirationDurationSeconds,
                ],
            ],
        ];
    }
}
