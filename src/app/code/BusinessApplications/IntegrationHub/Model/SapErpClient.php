<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Model;

use BusinessApplications\IntegrationHub\Api\ErpClientInterface;

class SapErpClient implements ErpClientInterface
{
    public function sendOrder(
        int $orderId,
        ?string $correlationId = null
    ): string {
        return sprintf(
            'Order %d successfully sent to SAP ERP.',
            $orderId
        );
    }
}
