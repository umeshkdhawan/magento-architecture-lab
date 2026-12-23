<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Api;

interface ErpClientInterface
{
    public function sendOrder(
        int $orderId,
        ?string $correlationId = null
    ): string;
}
