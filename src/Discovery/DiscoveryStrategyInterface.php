<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Discovery;

use HamidouIe\SymfonyEureka\Dto\EurekaInstance;

interface DiscoveryStrategyInterface
{
    /**
     * @param list<EurekaInstance> $instances
     */
    public function pickInstance(array $instances): ?EurekaInstance;
}
