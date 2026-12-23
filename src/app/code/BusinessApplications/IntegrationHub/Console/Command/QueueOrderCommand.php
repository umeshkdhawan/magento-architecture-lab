<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Console\Command;

use BusinessApplications\IntegrationHub\Model\Queue\OrderExportPublisher;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class QueueOrderCommand extends Command
{
    public function __construct(
        private readonly OrderExportPublisher $publisher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('integration:erp:queue-order')
            ->setDescription('Queue an order for ERP export')
            ->addArgument(
                'order_id',
                InputArgument::REQUIRED,
                'Magento Order ID'
            );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $orderId = (int)$input->getArgument('order_id');

        $correlationId = bin2hex(random_bytes(16));

        $this->publisher->publish(
            $orderId,
            $correlationId
        );

        $output->writeln(
            sprintf('Correlation ID: %s', $correlationId)
        );

        $output->writeln(
            sprintf('Order %d queued for ERP export.', $orderId)
        );

        return Command::SUCCESS;
    }
}
