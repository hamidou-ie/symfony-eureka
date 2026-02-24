<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Service;

final readonly class EurekaInstanceIdProvider
{
    public function __construct(private EurekaConfig $config)
    {
    }

    public function getInstanceId(): string
    {
        if ($this->config->instanceId !== null && $this->config->instanceId !== '') {
            return $this->config->instanceId;
        }

        $hostPart = $this->config->preferIpAddress
            ? $this->config->instanceIpAddr
            : $this->config->instanceHostName;

        $suffix = $this->config->instanceIdSuffix;
        if ($suffix === null || $suffix === '') {
            $suffix = (string) $this->config->instancePort;
        }

        return sprintf('%s:%s:%s', $hostPart, $this->config->appName, $suffix);
    }
}
