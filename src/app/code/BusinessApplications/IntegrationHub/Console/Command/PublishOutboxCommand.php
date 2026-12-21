<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Console\Command;

use BusinessApplications\IntegrationHub\Model\Outbox\OutboxRelay;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class PublishOutboxCommand extends Command
{
    public function __construct(
        private readonly OutboxRelay $outboxRelay
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('integration:erp:outbox:publish')
            ->setDescription('Publish pending ERP outbox records');
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $this->outboxRelay->execute();

        $output->writeln('Outbox relay execution completed.');

        return Command::SUCCESS;
    }
}
