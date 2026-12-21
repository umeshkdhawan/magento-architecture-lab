<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Cron;

use BusinessApplications\IntegrationHub\Model\Outbox\OutboxRelay;

class PublishOutbox
{
    public function __construct(
        private readonly OutboxRelay $outboxRelay
    ) {}

    public function execute(): void
    {
        $this->outboxRelay->execute();
    }
}
