<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\ResourceModel\Order as OrderResource;

class PersistOrderOutbox implements ObserverInterface
{
    public function __construct(
        private readonly OrderResource $orderResource
    ) {}

    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getOrder();

        if (!$order->getData('integration_hub_is_new_order')) {
            return;
        }

        $connection = $this->orderResource->getConnection();

        $connection->insertOnDuplicate(
            $this->orderResource->getTable('integration_erp_outbox'),
            [
                'order_id' => (int) $order->getEntityId(),
                'correlation_id' => bin2hex(random_bytes(16)),
                'status' => 'pending',
                'attempts' => 0
            ],
            ['order_id']
        );

        // throw new \RuntimeException(
        //     'SIMULATION: Transactional outbox rollback'
        // );

        $order->unsetData('integration_hub_is_new_order');
    }
}
