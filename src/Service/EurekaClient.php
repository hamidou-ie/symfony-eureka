<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Service;

use HamidouIe\SymfonyEureka\Discovery\DiscoveryStrategyInterface;
use HamidouIe\SymfonyEureka\Discovery\InstanceProviderInterface;
use HamidouIe\SymfonyEureka\Dto\EurekaInstance;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class EurekaClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private EurekaConfig $config,
        private EurekaInstanceIdProvider $instanceIdProvider,
        private EurekaRegistrationPayloadFactory $payloadFactory,
        private DiscoveryStrategyInterface $discoveryStrategy,
        private ?InstanceProviderInterface $instanceProvider = null,
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function register(): void
    {
        if (!$this->config->enabled) {
            $this->logger?->debug('Eureka disabled: skipping register');
            return;
        }

        $url = sprintf('%s/%s', $this->appsUrl(), $this->appName());
        $payload = $this->payloadFactory->create();

        $this->logger?->info('Registering in Eureka', [
            'url' => $url,
            'app' => $this->appName(),
            'instanceId' => $this->instanceIdProvider->getInstanceId(),
        ]);

        $response = $this->request('POST', $url, ['json' => $payload]);
        $status = $response->getStatusCode();

        if (!in_array($status, [200, 201, 204], true)) {
            throw new \RuntimeException(sprintf('Eureka register failed (HTTP %d): %s', $status, $response->getContent(false)));
        }
    }

    public function heartbeat(): void
    {
        if (!$this->config->enabled) {
            $this->logger?->debug('Eureka disabled: skipping heartbeat');
            return;
        }

        $url = sprintf('%s/%s/%s', $this->appsUrl(), $this->appName(), rawurlencode($this->instanceIdProvider->getInstanceId()));

        $this->logger?->debug('Sending Eureka heartbeat', [
            'url' => $url,
            'app' => $this->appName(),
            'instanceId' => $this->instanceIdProvider->getInstanceId(),
        ]);

        $response = $this->request('PUT', $url);
        $status = $response->getStatusCode();

        if (!in_array($status, [200, 204], true)) {
            throw new \RuntimeException(sprintf('Eureka heartbeat failed (HTTP %d): %s', $status, $response->getContent(false)));
        }
    }

    public function deregister(): void
    {
        if (!$this->config->enabled) {
            $this->logger?->debug('Eureka disabled: skipping deregister');
            return;
        }

        $url = sprintf('%s/%s/%s', $this->appsUrl(), $this->appName(), rawurlencode($this->instanceIdProvider->getInstanceId()));

        $this->logger?->info('Deregistering from Eureka', [
            'url' => $url,
            'app' => $this->appName(),
            'instanceId' => $this->instanceIdProvider->getInstanceId(),
        ]);

        $response = $this->request('DELETE', $url);
        $status = $response->getStatusCode();

        if (!in_array($status, [200, 202, 204], true)) {
            throw new \RuntimeException(sprintf('Eureka deregister failed (HTTP %d): %s', $status, $response->getContent(false)));
        }
    }

    /**
     * @return list<EurekaInstance>
     */
    public function fetchInstances(string $appName): array
    {
        if (!$this->config->enabled) {
            $this->logger?->debug('Eureka disabled: returning empty instance list', ['app' => $appName]);
            return [];
        }

        $appName = strtoupper($appName);
        $url = sprintf('%s/%s', $this->appsUrl(), $appName);

        try {
            $response = $this->request('GET', $url);
        } catch (\RuntimeException $e) {
            $this->logger?->warning('Eureka discovery request failed; using provider fallback', [
                'app' => $appName,
                'error' => $e->getMessage(),
            ]);

            return $this->getFallbackInstances($appName);
        }

        $status = $response->getStatusCode();
        if ($status === 404) {
            return [];
        }

        if ($status !== 200) {
            $this->logger?->warning('Eureka discovery returned unexpected status; using provider fallback', [
                'app' => $appName,
                'status' => $status,
                'body' => $response->getContent(false),
            ]);

            return $this->getFallbackInstances($appName);
        }

        $data = json_decode($response->getContent(false), true);
        if (!is_array($data)) {
            $this->logger?->warning('Eureka discovery returned non-JSON payload; using provider fallback', [
                'app' => $appName,
            ]);

            return $this->getFallbackInstances($appName);
        }

        $application = $data['application'] ?? null;
        if (!is_array($application)) {
            return $this->getFallbackInstances($appName);
        }

        $instancesData = $application['instance'] ?? [];
        if ($instancesData === [] || $instancesData === null) {
            return [];
        }

        if (is_array($instancesData) && $this->isAssoc($instancesData)) {
            $instancesData = [$instancesData];
        }

        if (!is_array($instancesData)) {
            return $this->getFallbackInstances($appName);
        }

        $instances = [];
        foreach ($instancesData as $instanceData) {
            if (!is_array($instanceData)) {
                continue;
            }

            $instance = EurekaInstance::fromEurekaArray($instanceData);
            if ($instance->status !== null && strtoupper($instance->status) !== 'UP') {
                continue;
            }

            $instances[] = $instance;
        }

        return $instances;
    }

    public function fetchInstance(string $appName): ?EurekaInstance
    {
        return $this->discoveryStrategy->pickInstance($this->fetchInstances($appName));
    }

    public function isRegistered(?string $instanceId = null): bool
    {
        if (!$this->config->enabled) {
            return false;
        }

        $instanceId ??= $this->instanceIdProvider->getInstanceId();
        $url = sprintf('%s/%s/%s', $this->appsUrl(), $this->appName(), rawurlencode($instanceId));

        try {
            $response = $this->request('GET', $url);
        } catch (\RuntimeException) {
            return false;
        }

        $status = $response->getStatusCode();
        if ($status === 200) {
            return true;
        }

        if ($status === 404) {
            return false;
        }

        return false;
    }

    private function appName(): string
    {
        return strtoupper($this->config->appName);
    }

    private function appsUrl(): string
    {
        return rtrim($this->config->serverUrl, '/') . '/apps';
    }

    /**
     * @return list<EurekaInstance>
     */
    private function getFallbackInstances(string $appName): array
    {
        if ($this->instanceProvider === null) {
            return [];
        }

        try {
            return $this->instanceProvider->getInstances($appName);
        } catch (\Throwable $e) {
            $this->logger?->warning('Instance provider fallback failed', [
                'app' => $appName,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * @param array<mixed> $array
     */
    private function isAssoc(array $array): bool
    {
        $keys = array_keys($array);
        foreach ($keys as $key) {
            if (!is_int($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function request(string $method, string $url, array $options = [])
    {
        $options['headers'] = array_merge(
            [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            $options['headers'] ?? [],
        );

        if ($this->config->basicUser !== null && $this->config->basicUser !== '' && $this->config->basicPassword !== null) {
            $options['auth_basic'] = [$this->config->basicUser, $this->config->basicPassword];
        }

        try {
            return $this->httpClient->request($method, $url, $options);
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException(sprintf('Eureka request failed (%s %s): %s', $method, $url, $e->getMessage()), 0, $e);
        }
    }
}
