<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Discovery;

use HamidouIe\SymfonyEureka\Dto\EurekaInstance;

final class RandomStrategy implements DiscoveryStrategyInterface
{
    public function pickInstance(array $instances): ?EurekaInstance
    {
        if ($instances === []) {
            return null;
        }

        return $instances[array_rand($instances)];
    }
}
