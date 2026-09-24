<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Model\Queue;

use Magento\Framework\MessageQueue\PublisherInterface;

class OrderExportPublisher
{
    private const TOPIC = 'businessapplications.erp.order.export';

    public function __construct(
        private readonly PublisherInterface $publisher
    ) {}

    public function publish(int $orderId): void
    {
        $this->publisher->publish(
            self::TOPIC,
            (string)$orderId
        );
    }
}
