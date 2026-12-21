<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class DetectNewOrder implements ObserverInterface
{
    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getOrder();

        $order->setData(
            'integration_hub_is_new_order',
            !$order->getEntityId()
        );
    }
}
