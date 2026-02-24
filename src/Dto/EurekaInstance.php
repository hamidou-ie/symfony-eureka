<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Dto;

final readonly class EurekaInstance
{
    public function __construct(
        public ?string $instanceId,
        public ?string $hostName,
        public ?string $ipAddr,
        public ?int $port,
        public ?bool $portEnabled,
        public ?string $homePageUrl,
        public ?string $statusPageUrl,
        public ?string $healthCheckUrl,
        public ?string $status,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromEurekaArray(array $data): self
    {
        $port = null;
        $portEnabled = null;
        if (isset($data['port']) && is_array($data['port'])) {
            $port = isset($data['port']['$']) ? (int) $data['port']['$'] : null;
            if (isset($data['port']['@enabled'])) {
                $portEnabled = filter_var((string) $data['port']['@enabled'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            }
        }

        return new self(
            instanceId: isset($data['instanceId']) ? (string) $data['instanceId'] : null,
            hostName: isset($data['hostName']) ? (string) $data['hostName'] : null,
            ipAddr: isset($data['ipAddr']) ? (string) $data['ipAddr'] : null,
            port: $port,
            portEnabled: $portEnabled,
            homePageUrl: isset($data['homePageUrl']) ? (string) $data['homePageUrl'] : null,
            statusPageUrl: isset($data['statusPageUrl']) ? (string) $data['statusPageUrl'] : null,
            healthCheckUrl: isset($data['healthCheckUrl']) ? (string) $data['healthCheckUrl'] : null,
            status: isset($data['status']) ? (string) $data['status'] : null,
        );
    }
}
