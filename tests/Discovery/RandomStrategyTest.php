<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Tests\Discovery;

use HamidouIe\SymfonyEureka\Discovery\RandomStrategy;
use HamidouIe\SymfonyEureka\Dto\EurekaInstance;
use PHPUnit\Framework\TestCase;

final class RandomStrategyTest extends TestCase
{
    public function testReturnsNullWhenEmpty(): void
    {
        $strategy = new RandomStrategy();

        self::assertNull($strategy->pickInstance([]));
    }

    public function testReturnsOneOfProvidedInstances(): void
    {
        $strategy = new RandomStrategy();

        $a = new EurekaInstance('a', 'a', '127.0.0.1', 1, true, null, null, null, 'UP');
        $b = new EurekaInstance('b', 'b', '127.0.0.1', 2, true, null, null, null, 'UP');

        $picked = $strategy->pickInstance([$a, $b]);

        self::assertNotNull($picked);
        self::assertContains($picked, [$a, $b]);
    }
}
