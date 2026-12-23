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

    public function publish(
        int $orderId,
        ?string $correlationId = null
    ): void {
        $correlationId ??= bin2hex(random_bytes(16));

        $message = json_encode([
            'order_id' => $orderId,
            'retry_count' => 0,
            'correlation_id' => $correlationId,
        ], JSON_THROW_ON_ERROR);

        $this->publisher->publish(
            self::TOPIC,
            $message
        );
    }
}
