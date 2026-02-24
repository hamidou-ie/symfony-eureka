<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('eureka');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->booleanNode('enabled')->defaultNull()->end()
                ->scalarNode('server_url')->defaultNull()->end()
                ->scalarNode('app_name')->defaultNull()->end()
                ->arrayNode('instance')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('port')->defaultNull()->end()
                        ->scalarNode('hostname')->defaultNull()->end()
                        ->scalarNode('ip')->defaultNull()->end()
                        ->booleanNode('prefer_ip')->defaultNull()->end()
                        ->scalarNode('id')->defaultNull()->end()
                        ->scalarNode('suffix')->defaultNull()->end()
                        ->scalarNode('status')->defaultNull()->end()
                        ->scalarNode('overridden_status')->defaultNull()->end()
                        ->scalarNode('home_page_url')->defaultNull()->end()
                        ->scalarNode('status_page_url')->defaultNull()->end()
                        ->scalarNode('health_check_url')->defaultNull()->end()
                        ->scalarNode('vip_address')->defaultNull()->end()
                        ->scalarNode('secure_vip_address')->defaultNull()->end()
                        ->arrayNode('secure_port')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->integerNode('port')->defaultNull()->end()
                                ->booleanNode('enabled')->defaultNull()->end()
                            ->end()
                        ->end()
                        ->integerNode('country_id')->defaultNull()->end()
                    ->end()
                ->end()
                ->arrayNode('lease')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('renewal_interval')->defaultNull()->end()
                        ->integerNode('expiration')->defaultNull()->end()
                    ->end()
                ->end()
                ->arrayNode('basic_auth')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('user')->defaultNull()->end()
                        ->scalarNode('password')->defaultNull()->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
