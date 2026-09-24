<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Model\Queue;

use BusinessApplications\IntegrationHub\Api\ErpClientInterface;
use Magento\Framework\MessageQueue\PublisherInterface;
use Throwable;

class OrderExportConsumer
{
    private const DLQ_TOPIC =
    'businessapplications.erp.order.export.failed';

    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly ErpClientInterface $erpClient,
        private readonly PublisherInterface $publisher
    ) {}

    public function process(string $orderId): void
    {
        $orderId = (int)$orderId;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                echo sprintf(
                    "Processing order %d - attempt %d\n",
                    $orderId,
                    $attempt
                );

                $result = $this->erpClient->sendOrder($orderId);

                echo $result . PHP_EOL;

                return;
            } catch (Throwable $exception) {
                echo sprintf(
                    "Attempt %d failed: %s\n",
                    $attempt,
                    $exception->getMessage()
                );

                if ($attempt < self::MAX_ATTEMPTS) {
                    $delay = 2 ** ($attempt - 1);

                    echo sprintf(
                        "Retrying in %d second(s)...\n",
                        $delay
                    );

                    sleep($delay);
                }
            }
        }

        $failureMessage = json_encode([
            'order_id' => $orderId,
            'reason' => 'ERP export failed after retries',
            'attempts' => self::MAX_ATTEMPTS,
            'failed_at' => date(DATE_ATOM),
        ], JSON_THROW_ON_ERROR);

        $this->publisher->publish(
            self::DLQ_TOPIC,
            $failureMessage
        );

        echo sprintf(
            "Order %d moved to DLQ after %d attempts.\n",
            $orderId,
            self::MAX_ATTEMPTS
        );
    }
}
