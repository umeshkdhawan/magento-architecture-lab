<?php

declare(strict_types=1);

namespace BusinessApplications\IntegrationHub\Model;

use BusinessApplications\IntegrationHub\Api\ErpClientInterface;
use Magento\Framework\HTTP\Client\Curl;
use RuntimeException;

class HttpErpClient implements ErpClientInterface
{
    private const ERP_URL = 'http://fake-erp:8080/orders';

    public function __construct(
        private readonly Curl $curl
    ) {}

    public function sendOrder(
        int $orderId,
        ?string $correlationId = null
    ): string {
        $payload = json_encode([
            'order_id' => $orderId,
        ], JSON_THROW_ON_ERROR);

        $this->curl->addHeader('Content-Type', 'application/json');
        $this->curl->addHeader(
            'Idempotency-Key',
            sprintf('magento-order-%d', $orderId)
        );
        $this->curl->addHeader(
            'X-Correlation-ID',
            $correlationId ?? bin2hex(random_bytes(16))
        );
        $this->curl->post(self::ERP_URL, $payload);

        $status = $this->curl->getStatus();

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException(
                sprintf('ERP request failed with HTTP status %d', $status)
            );
        }

        $response = json_decode(
            $this->curl->getBody(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return $response['message'] ?? 'ERP request completed.';
    }
}
