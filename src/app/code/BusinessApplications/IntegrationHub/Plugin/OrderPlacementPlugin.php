<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Plugin;

use BusinessApplications\IntegrationHub\Model\Queue\OrderExportPublisher;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderManagementInterface;
use Psr\Log\LoggerInterface;

class OrderPlacementPlugin
{
    public function __construct(
        private readonly OrderExportPublisher $publisher,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Queue the successfully placed order for asynchronous ERP export.
     *
     * @param OrderManagementInterface $subject
     * @param OrderInterface $result
     * @return OrderInterface
     */
    public function afterPlace(
        OrderManagementInterface $subject,
        OrderInterface $result
    ): OrderInterface {
        $orderId = (int) $result->getEntityId();

        if ($orderId <= 0) {
            return $result;
        }

        try {
            $this->publisher->publish($orderId);

            $this->logger->info(
                'Order queued for ERP export.',
                ['order_id' => $orderId]
            );
        } catch (\Exception $exception) {
            $this->logger->error(
                'Failed to queue order for ERP export.',
                [
                    'order_id' => $orderId,
                    'exception' => $exception
                ]
            );
        }

        return $result;
    }
}
