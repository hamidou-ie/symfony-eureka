<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Discovery;

use HamidouIe\SymfonyEureka\Dto\EurekaInstance;

interface InstanceProviderInterface
{
    /**
     * Called when Eureka is unreachable or returns an unexpected payload.
     *
     * @return list<EurekaInstance>
     */
    public function getInstances(string $appName): array;
}
