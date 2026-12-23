#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/../.."

echo "Checking RabbitMQ availability..."

docker compose exec -T rabbitmq \
    rabbitmq-diagnostics -q check_running

echo "Configuring ERP retry policy..."

docker compose exec -T rabbitmq rabbitmqctl set_policy \
    erp-retry-policy \
    '^businessapplications\.erp\.order\.export\.retry$' \
    '{"message-ttl":10000,"dead-letter-exchange":"magento","dead-letter-routing-key":"businessapplications.erp.order.export"}' \
    --apply-to queues

echo "Verifying RabbitMQ policies..."

docker compose exec -T rabbitmq rabbitmqctl list_policies

echo "RabbitMQ configuration completed."
