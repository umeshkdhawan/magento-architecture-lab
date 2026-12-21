<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Model\Outbox;

use BusinessApplications\IntegrationHub\Model\Queue\OrderExportPublisher;
use Magento\Sales\Model\ResourceModel\Order as OrderResource;
use Magento\Framework\Lock\LockManagerInterface;
use Psr\Log\LoggerInterface;

class OutboxRelay
{
    private const LOCK_NAME = 'integration_erp_outbox_relay';
    private const BATCH_SIZE = 100;

    public function __construct(
        private readonly OrderResource $orderResource,
        private readonly OrderExportPublisher $publisher,
        private readonly LockManagerInterface $lockManager,
        private readonly LoggerInterface $logger
    ) {}

    public function execute(): void
    {
        if (!$this->lockManager->lock(self::LOCK_NAME, 0)) {
            return;
        }

        try {
            $this->processBatch();
        } finally {
            $this->lockManager->unlock(self::LOCK_NAME);
        }
    }

    private function processBatch(): void
    {
        $connection = $this->orderResource->getConnection();
        $table = $this->orderResource->getTable(
            'integration_erp_outbox'
        );

        $select = $connection->select()
            ->from($table)
            ->where('status = ?', 'pending')
            ->order('entity_id ASC')
            ->limit(self::BATCH_SIZE);

        $records = $connection->fetchAll($select);

        foreach ($records as $record) {
            $attempts = (int) $record['attempts'] + 1;
            $where = ['entity_id = ?' => (int) $record['entity_id']];

            try {
                $this->publisher->publish(
                    (int) $record['order_id']
                );
            } catch (\Exception $exception) {
                $connection->update(
                    $table,
                    [
                        'attempts' => $attempts,
                        'last_error' => $exception->getMessage()
                    ],
                    $where
                );

                $this->logger->error(
                    'ERP outbox publishing failed',
                    [
                        'order_id' => $record['order_id'],
                        'exception' => $exception
                    ]
                );

                continue;
            }

            $connection->update(
                $table,
                [
                    'status' => 'published',
                    'attempts' => $attempts,
                    'last_error' => null
                ],
                $where
            );
        }
    }
}
