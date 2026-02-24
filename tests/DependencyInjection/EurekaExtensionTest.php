<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Tests\DependencyInjection;

use HamidouIe\SymfonyEureka\Command\EurekaDeregisterCommand;
use HamidouIe\SymfonyEureka\Command\EurekaHeartbeatCommand;
use HamidouIe\SymfonyEureka\Command\EurekaRegisterCommand;
use HamidouIe\SymfonyEureka\DependencyInjection\EurekaExtension;
use HamidouIe\SymfonyEureka\Discovery\DiscoveryStrategyInterface;
use HamidouIe\SymfonyEureka\Discovery\RandomStrategy;
use HamidouIe\SymfonyEureka\Service\EurekaClient;
use HamidouIe\SymfonyEureka\Service\EurekaConfig;
use HamidouIe\SymfonyEureka\Service\EurekaInstanceIdProvider;
use HamidouIe\SymfonyEureka\Service\EurekaRegistrationPayloadFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class EurekaExtensionTest extends TestCase
{
    public function testRegistersCoreServicesAndAliases(): void
    {
        $container = new ContainerBuilder();
        $container->register(HttpClientInterface::class)->setSynthetic(true);

        $extension = new EurekaExtension();
        $extension->load([], $container);

        self::assertTrue($container->hasDefinition(EurekaConfig::class));
        self::assertTrue($container->hasDefinition(EurekaInstanceIdProvider::class));
        self::assertTrue($container->hasDefinition(EurekaRegistrationPayloadFactory::class));
        self::assertTrue($container->hasDefinition(EurekaClient::class));

        self::assertTrue($container->hasDefinition(EurekaRegisterCommand::class));
        self::assertTrue($container->hasDefinition(EurekaHeartbeatCommand::class));
        self::assertTrue($container->hasDefinition(EurekaDeregisterCommand::class));

        self::assertTrue($container->hasAlias(DiscoveryStrategyInterface::class));
        self::assertSame(RandomStrategy::class, (string) $container->getAlias(DiscoveryStrategyInterface::class));

        $configDef = $container->getDefinition(EurekaConfig::class);
        self::assertSame('%env(bool:EUREKA_ENABLED)%', $configDef->getArgument(0));
        self::assertSame('%env(EUREKA_SERVER_URL)%', $configDef->getArgument(1));
        self::assertSame('%env(EUREKA_APP_NAME)%', $configDef->getArgument(2));

        $clientDef = $container->getDefinition(EurekaClient::class);
        self::assertFalse($clientDef->isPublic());

        $instanceProviderRef = $clientDef->getArgument(5);
        self::assertInstanceOf(Reference::class, $instanceProviderRef);
        self::assertSame(ContainerBuilder::IGNORE_ON_INVALID_REFERENCE, $instanceProviderRef->getInvalidBehavior());
    }
}
