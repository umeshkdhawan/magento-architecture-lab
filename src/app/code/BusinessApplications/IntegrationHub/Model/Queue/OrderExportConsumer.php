<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Model\Queue;

use BusinessApplications\IntegrationHub\Api\ErpClientInterface;
use Magento\Framework\MessageQueue\PublisherInterface;
use Throwable;

class OrderExportConsumer
{
    private const RETRY_TOPIC = 'businessapplications.erp.order.export.retry';
    private const DLQ_TOPIC = 'businessapplications.erp.order.export.failed';
    private const MAX_RETRIES = 3;

    public function __construct(
        private readonly ErpClientInterface $erpClient,
        private readonly PublisherInterface $publisher
    ) {}

    public function process(string $message): void
    {
        $data = json_decode($message, true, 512, JSON_THROW_ON_ERROR);

        // Support both legacy integer messages and new JSON payloads.
        if (is_int($data)) {
            $data = [
                'order_id' => $data,
                'retry_count' => 0,
            ];
        }

        if (
            !is_array($data) || !isset($data['order_id'])
            || !is_numeric($data['order_id'])
            || (int) $data['order_id'] <= 0
        ) {
            throw new \InvalidArgumentException('Invalid ERP order message');
        }

        $orderId = (int) $data['order_id'];
        $retryCount = (int) ($data['retry_count'] ?? 0);

        echo sprintf(
            "[CONSUMER] pid=%d order=%d retry=%d time=%s\n",
            getmypid(),
            $orderId,
            $retryCount,
            date('c')
        );

        echo sprintf(
            "Processing order %d (retry count: %d)\n",
            $orderId,
            $retryCount
        );

        try {
            $result = $this->erpClient->sendOrder($orderId);
            echo sprintf(
                "[ERP_SUCCESS] order=%d response=%s\n",
                $orderId,
                $result
            );

            if ($orderId === 99994 && getenv('SIMULATE_CONSUMER_CRASH') === '1') {
                echo "[CRASH_SIMULATION] ERP succeeded; terminating before ACK\n";
                exit(1);
            }

            echo $result . PHP_EOL;
        } catch (Throwable $exception) {
            echo sprintf(
                "ERP call failed: %s\n",
                $exception->getMessage()
            );

            if ($retryCount < self::MAX_RETRIES) {
                $data['retry_count'] = $retryCount + 1;

                $this->publisher->publish(
                    self::RETRY_TOPIC,
                    json_encode($data, JSON_THROW_ON_ERROR)
                );

                echo sprintf(
                    "Order %d scheduled for retry %d/%d.\n",
                    $orderId,
                    $data['retry_count'],
                    self::MAX_RETRIES
                );

                return;
            }

            $data['failure_reason'] = $exception->getMessage();

            $this->publisher->publish(
                self::DLQ_TOPIC,
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            echo sprintf(
                "Order %d exhausted retries and moved to DLQ.\n",
                $orderId
            );
        }
    }
}
