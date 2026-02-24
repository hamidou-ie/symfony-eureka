<?php

declare(strict_types=1);

namespace HamidouIe\SymfonyEureka\Command;

use HamidouIe\SymfonyEureka\Service\EurekaClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:eureka:heartbeat',
    description: 'Send a Eureka heartbeat for this service instance',
)]
final class EurekaHeartbeatCommand extends Command
{
    public function __construct(private readonly EurekaClient $eurekaClient)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->eurekaClient->heartbeat();
            $output->writeln('<info>Eureka heartbeat OK</info>');

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $output->writeln(sprintf('<error>Eureka heartbeat failed: %s</error>', $e->getMessage()));

            return Command::FAILURE;
        }
    }
}
