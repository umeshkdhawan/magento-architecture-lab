<?php

namespace BusinessApplications\IntegrationHub\Model;

use BusinessApplications\IntegrationHub\Api\ErpClientInterface;

class FakeErpClient implements ErpClientInterface
{
    public function sendOrder(
        int $orderId,
        ?string $correlationId = null
    ): string {
        return sprintf(
            'Order %d successfully sent to Fake ERP.',
            $orderId
        );
    }
}
