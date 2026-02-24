<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\DependencyInjection;

use HamidouIe\SymfonyEureka\Command\EurekaDeregisterCommand;
use HamidouIe\SymfonyEureka\Command\EurekaHeartbeatCommand;
use HamidouIe\SymfonyEureka\Command\EurekaRegisterCommand;
use HamidouIe\SymfonyEureka\Discovery\DiscoveryStrategyInterface;
use HamidouIe\SymfonyEureka\Discovery\InstanceProviderInterface;
use HamidouIe\SymfonyEureka\Discovery\RandomStrategy;
use HamidouIe\SymfonyEureka\Service\EurekaClient;
use HamidouIe\SymfonyEureka\Service\EurekaConfig;
use HamidouIe\SymfonyEureka\Service\EurekaInstanceIdProvider;
use HamidouIe\SymfonyEureka\Service\EurekaRegistrationPayloadFactory;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class EurekaExtension extends Extension
{
    /**
     * @param array<array<string, mixed>> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        /** @var array<string, mixed> $config */
        $config = $this->processConfiguration($configuration, $configs);

        $enabled = $this->valueOrEnv($config, 'enabled', '%env(bool:EUREKA_ENABLED)%');
        $serverUrl = $this->valueOrEnv($config, 'server_url', '%env(EUREKA_SERVER_URL)%');
        $appName = $this->valueOrEnv($config, 'app_name', '%env(EUREKA_APP_NAME)%');

        $instance = (array) ($config['instance'] ?? []);
        $instancePort = $this->valueOrEnv($instance, 'port', '%env(int:EUREKA_INSTANCE_PORT)%');
        $instanceHostName = $this->valueOrEnv($instance, 'hostname', '%env(EUREKA_INSTANCE_HOSTNAME)%');
        $instanceIpAddr = $this->valueOrEnv($instance, 'ip', '%env(EUREKA_INSTANCE_IP)%');
        $preferIpAddress = $this->valueOrEnv($instance, 'prefer_ip', '%env(bool:EUREKA_PREFER_IP)%');
        $instanceId = $this->valueOrEnv($instance, 'id', '%env(default::EUREKA_INSTANCE_ID)%');
        $instanceIdSuffix = $this->valueOrEnv($instance, 'suffix', '%env(default::EUREKA_INSTANCE_SUFFIX)%');

        $status = $this->valueOrEnv($instance, 'status', '%env(EUREKA_STATUS)%');
        $overriddenStatus = $this->valueOrEnv($instance, 'overridden_status', '%env(EUREKA_OVERRIDDEN_STATUS)%');
        $homePageUrl = $this->valueOrEnv($instance, 'home_page_url', '%env(default::EUREKA_HOME_PAGE_URL)%');
        $statusPageUrl = $this->valueOrEnv($instance, 'status_page_url', '%env(default::EUREKA_STATUS_PAGE_URL)%');
        $healthCheckUrl = $this->valueOrEnv($instance, 'health_check_url', '%env(default::EUREKA_HEALTH_CHECK_URL)%');
        $vipAddress = $this->valueOrEnv($instance, 'vip_address', '%env(default::EUREKA_VIP_ADDRESS)%');
        $secureVipAddress = $this->valueOrEnv($instance, 'secure_vip_address', '%env(default::EUREKA_SECURE_VIP_ADDRESS)%');

        $securePortConfig = (array) ($instance['secure_port'] ?? []);
        $securePort = $this->valueOrEnv($securePortConfig, 'port', '%env(int:EUREKA_SECURE_PORT)%');
        $securePortEnabled = $this->valueOrEnv($securePortConfig, 'enabled', '%env(bool:EUREKA_SECURE_PORT_ENABLED)%');

        $countryId = $this->valueOrEnv($instance, 'country_id', '%env(int:EUREKA_COUNTRY_ID)%');

        $lease = (array) ($config['lease'] ?? []);
        $leaseRenewalIntervalSeconds = $this->valueOrEnv($lease, 'renewal_interval', '%env(int:EUREKA_LEASE_RENEWAL_INTERVAL)%');
        $leaseExpirationDurationSeconds = $this->valueOrEnv($lease, 'expiration', '%env(int:EUREKA_LEASE_EXPIRATION)%');

        $basicAuth = (array) ($config['basic_auth'] ?? []);
        $basicUser = $this->valueOrEnv($basicAuth, 'user', '%env(default::EUREKA_BASIC_USER)%');
        $basicPassword = $this->valueOrEnv($basicAuth, 'password', '%env(default::EUREKA_BASIC_PASSWORD)%');

        $container
            ->setDefinition(EurekaConfig::class, (new Definition(EurekaConfig::class))
                ->setArguments([
                    $enabled,
                    $serverUrl,
                    $appName,
                    $instancePort,
                    $instanceHostName,
                    $instanceIpAddr,
                    $preferIpAddress,
                    $instanceId,
                    $instanceIdSuffix,
                    $status,
                    $overriddenStatus,
                    $homePageUrl,
                    $statusPageUrl,
                    $healthCheckUrl,
                    $vipAddress,
                    $secureVipAddress,
                    $securePort,
                    $securePortEnabled,
                    $countryId,
                    $leaseRenewalIntervalSeconds,
                    $leaseExpirationDurationSeconds,
                    $basicUser,
                    $basicPassword,
                ])
                ->setPublic(false));

        $container->register(RandomStrategy::class)->setAutowired(true)->setAutoconfigured(true);
    $container->setAlias(DiscoveryStrategyInterface::class, RandomStrategy::class);

        $container->register(EurekaInstanceIdProvider::class)->setAutowired(true)->setAutoconfigured(true);
        $container->register(EurekaRegistrationPayloadFactory::class)->setAutowired(true)->setAutoconfigured(true);

        $container
            ->setDefinition(EurekaClient::class, (new Definition(EurekaClient::class))
                ->setArguments([
                    new Reference(HttpClientInterface::class),
                    new Reference(EurekaConfig::class),
                    new Reference(EurekaInstanceIdProvider::class),
                    new Reference(EurekaRegistrationPayloadFactory::class),
                    new Reference(DiscoveryStrategyInterface::class),
                    new Reference(InstanceProviderInterface::class, ContainerBuilder::IGNORE_ON_INVALID_REFERENCE),
                    new Reference('logger', ContainerBuilder::IGNORE_ON_INVALID_REFERENCE),
                ])
                ->setPublic(false)
                ->setAutowired(false)
                ->setAutoconfigured(true));

        $container->register(EurekaRegisterCommand::class)
            ->setAutowired(true)
            ->setAutoconfigured(true)
            ->addTag('console.command');

        $container->register(EurekaHeartbeatCommand::class)
            ->setAutowired(true)
            ->setAutoconfigured(true)
            ->addTag('console.command');

        $container->register(EurekaDeregisterCommand::class)
            ->setAutowired(true)
            ->setAutoconfigured(true)
            ->addTag('console.command');
    }

    /**
     * @param array<string, mixed> $config
     * @return mixed
     */
    private function valueOrEnv(array $config, string $key, string $envExpression)
    {
        if (array_key_exists($key, $config) && $config[$key] !== null) {
            return $config[$key];
        }

        return $envExpression;
    }
}
