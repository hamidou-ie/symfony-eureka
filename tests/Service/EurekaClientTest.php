<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Tests\Service;

use HamidouIe\SymfonyEureka\Discovery\InstanceProviderInterface;
use HamidouIe\SymfonyEureka\Discovery\RandomStrategy;
use HamidouIe\SymfonyEureka\Dto\EurekaInstance;
use HamidouIe\SymfonyEureka\Service\EurekaClient;
use HamidouIe\SymfonyEureka\Service\EurekaInstanceIdProvider;
use HamidouIe\SymfonyEureka\Service\EurekaRegistrationPayloadFactory;
use HamidouIe\SymfonyEureka\Tests\Support\EurekaConfigFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class EurekaClientTest extends TestCase
{
    public function testRegisterSkipsWhenDisabled(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient->expects(self::never())->method('request');

        $config = EurekaConfigFactory::create(['enabled' => false]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
        );

        $client->register();

        self::assertTrue(true);
    }

    public function testRegisterThrowsOnUnexpectedStatus(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(500);
        $response->expects(self::once())->method('getContent')->with(false)->willReturn('boom');

        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willReturn($response);

        $config = EurekaConfigFactory::create(['enabled' => true]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Eureka register failed');

        $client->register();
    }

    public function testHeartbeatAddsDefaultHeadersAndBasicAuthWhenConfigured(): void
    {
        $captured = [];

        $httpClient = new MockHttpClient(function (string $method, string $url, array $options) use (&$captured): MockResponse {
            $captured = ['method' => $method, 'url' => $url, 'options' => $options];

            return new MockResponse('', ['http_code' => 204]);
        });

        $config = EurekaConfigFactory::create([
            'enabled' => true,
            'basicUser' => 'user',
            'basicPassword' => 'pass',
        ]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
        );

        $client->heartbeat();

        self::assertSame('PUT', $captured['method']);
        self::assertArrayHasKey('headers', $captured['options']);

        $headers = $captured['options']['headers'];
        self::assertSame('application/json', $this->getHeaderValue($headers, 'Accept'));
        self::assertSame('application/json', $this->getHeaderValue($headers, 'Content-Type'));

        if (array_key_exists('auth_basic', $captured['options'])) {
            self::assertSame(['user', 'pass'], $captured['options']['auth_basic']);
        } else {
            $expected = 'Basic ' . base64_encode('user:pass');
            self::assertSame($expected, $this->getHeaderValue($headers, 'Authorization'));
        }
    }

    /**
     * @param array<int, string>|array<string, string> $headers
     */
    private function getHeaderValue(array $headers, string $name): ?string
    {
        if (array_key_exists($name, $headers)) {
            return (string) $headers[$name];
        }

        $lowerName = strtolower($name);
        foreach ($headers as $key => $value) {
            if (is_string($key) && strtolower($key) === $lowerName) {
                return (string) $value;
            }
        }

        foreach ($headers as $value) {
            if (!is_string($value)) {
                continue;
            }

            $prefix = $name . ':';
            if (str_starts_with(strtolower($value), strtolower($prefix))) {
                return trim(substr($value, strlen($prefix)));
            }
        }

        return null;
    }

    public function testFetchInstancesReturnsEmptyWhenDisabled(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient->expects(self::never())->method('request');

        $config = EurekaConfigFactory::create(['enabled' => false]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
        );

        self::assertSame([], $client->fetchInstances('anything'));
    }

    public function testFetchInstancesFiltersNonUpInstances(): void
    {
        $payload = json_encode([
            'application' => [
                'instance' => [
                    [
                        'instanceId' => 'a',
                        'hostName' => 'a',
                        'ipAddr' => '127.0.0.1',
                        'port' => ['$' => 8080, '@enabled' => 'true'],
                        'status' => 'UP',
                    ],
                    [
                        'instanceId' => 'b',
                        'hostName' => 'b',
                        'ipAddr' => '127.0.0.1',
                        'port' => ['$' => 8081, '@enabled' => 'true'],
                        'status' => 'DOWN',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $httpClient = new MockHttpClient([new MockResponse($payload, ['http_code' => 200])]);

        $config = EurekaConfigFactory::create(['enabled' => true]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
        );

        $instances = $client->fetchInstances('my-app');

        self::assertCount(1, $instances);
        self::assertSame('a', $instances[0]->instanceId);
    }

    public function testFetchInstancesReturnsEmptyOn404(): void
    {
        $httpClient = new MockHttpClient([new MockResponse('', ['http_code' => 404])]);

        $config = EurekaConfigFactory::create(['enabled' => true]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
        );

        self::assertSame([], $client->fetchInstances('missing'));
    }

    public function testFetchInstancesFallsBackToProviderOnTransportFailure(): void
    {
        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willThrowException(new class('network') extends \RuntimeException implements TransportExceptionInterface {
        });

        $config = EurekaConfigFactory::create(['enabled' => true]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $provider = new class() implements InstanceProviderInterface {
            public function getInstances(string $appName): array
            {
                return [new EurekaInstance('fallback', 'host', '127.0.0.1', 1234, true, null, null, null, 'UP')];
            }
        };

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
            instanceProvider: $provider,
        );

        $instances = $client->fetchInstances('my-app');

        self::assertCount(1, $instances);
        self::assertSame('fallback', $instances[0]->instanceId);
    }

    public function testFetchInstancesFallsBackToProviderOnInvalidJson(): void
    {
        $httpClient = new MockHttpClient([new MockResponse('not-json', ['http_code' => 200])]);

        $config = EurekaConfigFactory::create(['enabled' => true]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $provider = new class() implements InstanceProviderInterface {
            public function getInstances(string $appName): array
            {
                return [new EurekaInstance('fallback2', 'host', '127.0.0.1', 1234, true, null, null, null, 'UP')];
            }
        };

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
            instanceProvider: $provider,
        );

        $instances = $client->fetchInstances('my-app');

        self::assertCount(1, $instances);
        self::assertSame('fallback2', $instances[0]->instanceId);
    }

    public function testIsRegisteredReturnsTrueOn200AndFalseOn404(): void
    {
        $httpClient = new MockHttpClient([
            new MockResponse('', ['http_code' => 200]),
            new MockResponse('', ['http_code' => 404]),
        ]);

        $config = EurekaConfigFactory::create(['enabled' => true]);
        $idProvider = new EurekaInstanceIdProvider($config);
        $payloadFactory = new EurekaRegistrationPayloadFactory($config, $idProvider);

        $client = new EurekaClient(
            httpClient: $httpClient,
            config: $config,
            instanceIdProvider: $idProvider,
            payloadFactory: $payloadFactory,
            discoveryStrategy: new RandomStrategy(),
        );

        self::assertTrue($client->isRegistered('id-1'));
        self::assertFalse($client->isRegistered('id-2'));
    }
}
