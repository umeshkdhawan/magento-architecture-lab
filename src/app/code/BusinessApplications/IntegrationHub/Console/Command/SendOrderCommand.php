<?php

namespace BusinessApplications\IntegrationHub\Console\Command;

use BusinessApplications\IntegrationHub\Api\ErpClientInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class SendOrderCommand extends Command
{
    private const ARG_ORDER_ID = 'order_id';

    public function __construct(
        private readonly ErpClientInterface $erpClient
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('integration:erp:send-order')
            ->setDescription('Send an order to the fake ERP')
            ->addArgument(
                self::ARG_ORDER_ID,
                InputArgument::REQUIRED,
                'Magento Order ID'
            );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $orderId = (int)$input->getArgument(self::ARG_ORDER_ID);

        $result = $this->erpClient->sendOrder($orderId);

        $output->writeln($result);

        return Command::SUCCESS;
    }
}
