# Magento Architecture & Integration Lab

Hands-on Magento / Adobe Commerce architecture learning environment focused on
Docker, enterprise integrations, RabbitMQ messaging, reliability patterns and
solution-architecture concepts.

## Purpose

This repository preserves the configuration and custom code created during the
learning exercises.

Magento standard source files and Composer dependencies are intentionally not
stored in Git. They can be recreated using Composer.

---

## Technology Stack

- Magento Open Source 2.4.8-p5
- PHP 8.3 FPM
- Nginx
- MySQL 8.4
- Redis 7
- OpenSearch 3
- RabbitMQ 4 Management
- Docker / Docker Compose
- Fake ERP service (Python)

---

## Repository Contents

Important custom files stored in Git:

```text
magento-lab/
├── compose.yaml
├── docker/
│   ├── php/
│   │   ├── Dockerfile
│   │   └── conf.d/magento.ini
│   ├── nginx/
│   │   └── default.conf
│   ├── mysql/
│   │   └── my.cnf
│   └── rabbitmq/
│       └── configure.sh
│
├── fake-erp/
│   └── server.py
│
├── src/app/code/BusinessApplications/IntegrationHub/
├── .gitignore
└── README.md
```

The Docker configuration already contains the PHP extensions and configuration
required by this lab.

PHP configuration includes:

```text
memory_limit = 2G
max_execution_time = 1800
```

Installed PHP extensions include:

```text
bcmath
ftp
intl
pdo_mysql
soap
sockets
xsl
zip
gd
opcache
sodium
```

Composer v2 is also installed inside the PHP container.

---

# Fresh Machine Setup

Use these steps when recreating the lab on another machine.

## 1. Prerequisites

Install:

- Git
- Docker Desktop
- WSL2 / Ubuntu when running on Windows

Clone this repository inside the Linux/WSL filesystem.

```bash
git clone <GITHUB-REPOSITORY-URL> magento-lab
cd magento-lab
```

---

## 2. Recreate Magento Project

Magento standard project files are NOT committed to this repository.

Recreate Magento Open Source 2.4.8-p5 using Composer.

The Magento project must ultimately exist under:

```text
magento-lab/src/
```

Use Magento/Adobe Commerce Composer repository credentials when requested.

Example:

```bash
composer create-project \
  --repository-url=https://repo.magento.com/ \
  magento/project-community-edition=2.4.8-p5 \
  magento-source
```

Then copy the generated Magento project files into `src/` while preserving the
custom module already cloned from Git:

```bash
cp -a magento-source/. src/
rm -rf magento-source
```

Verify that the following custom module still exists:

```text
src/app/code/BusinessApplications/IntegrationHub/
```

> Do not replace or delete the custom IntegrationHub module while copying the
> Magento project files.

---

## 3. Environment Variables

Create the local `.env` file used by `compose.yaml`.

The Docker configuration expects environment variables for items such as:

```text
MAGENTO_HTTP_PORT
MYSQL_DATABASE
MYSQL_USER
MYSQL_PASSWORD
MYSQL_ROOT_PASSWORD

OPENSEARCH_PORT
OPENSEARCH_INITIAL_ADMIN_PASSWORD

REDIS_PORT

RABBITMQ_DEFAULT_USER
RABBITMQ_DEFAULT_PASS
RABBITMQ_AMQP_PORT
RABBITMQ_MANAGEMENT_PORT
```

`.env` is intentionally excluded from Git because it contains
machine/environment-specific configuration and credentials.

For this lab the host ports used were:

```text
Magento / Nginx       8081
OpenSearch            9201
Redis                  6380
RabbitMQ AMQP          5673
RabbitMQ Management   15674
Fake ERP               8090
```

Container-to-container communication uses the Docker service ports, not these
host mappings.

---

## 4. Build the Docker Environment

```bash
docker compose build
docker compose up -d
```

Verify:

```bash
docker compose ps
```

Expected services:

```text
php
nginx
db
opensearch
redis
rabbitmq
fake-erp
```

All services communicate through the Docker network named:

```text
magento
```

Persistent Docker volumes are used for MySQL, OpenSearch, Redis and RabbitMQ.

---

## 5. Composer Dependencies

If dependencies need to be restored:

```bash
docker compose exec php composer install
```

The `vendor/` directory is intentionally not committed to Git.

---

## 6. Magento Installation / Configuration

Magento should use Docker service names for internal communication.

```text
Database      db
OpenSearch    opensearch
Redis         redis
RabbitMQ      rabbitmq
```

After Magento installation/configuration, run:

```bash
docker compose exec php php bin/magento setup:upgrade
docker compose exec php php bin/magento cache:flush
```

Magento storefront:

```text
http://localhost:8081
```

---

## 7. RabbitMQ

RabbitMQ Management UI:

```text
http://localhost:15674
```

Docker host mappings used by this lab:

```text
Host 5673  -> RabbitMQ 5672
Host 15674 -> RabbitMQ 15672
```

Magento itself connects to RabbitMQ using the internal Docker service:

```text
host: rabbitmq
port: 5672
```

Magento AMQP configuration resides in:

```text
src/app/etc/env.php
```

`env.php` is intentionally NOT committed because it contains
environment-specific configuration and credentials.

After configuring AMQP:

```bash
docker compose exec php php bin/magento setup:upgrade
docker compose exec php php bin/magento cache:flush
```

### Configure RabbitMQ retry policy

After Magento has created the message queues, execute:

```bash
./docker/rabbitmq/configure.sh
```

The script configures:

- Retry queue message TTL: 10 seconds.
- Dead-letter exchange: `magento`.
- Dead-letter routing key: `businessapplications.erp.order.export`.

The retry policy returns expired retry messages to the main queue.
RabbitMQ policies persist in the RabbitMQ data volume. Reapply the script
when recreating the environment or restoring RabbitMQ without its existing
data volume.

Verify the effective queue configuration:

```bash
docker compose exec rabbitmq rabbitmqctl list_queues \
  name arguments policy effective_policy_definition messages_ready \
  | grep businessapplications
```

The configured delay is a fixed retry interval, not exponential backoff.
The earlier TTL malfunction was resolved in the lab, but its precise root
cause was not confirmed.

---

# IntegrationHub Module

Custom module:

```text
BusinessApplications_IntegrationHub
```

Location:

```text
src/app/code/BusinessApplications/IntegrationHub/
```

The module is being used to learn enterprise integration architecture.

## ERP Client Abstraction

The integration uses:

```text
ErpClientInterface
```

Implementations explored include:

```text
FakeErpClient
SapErpClient
HttpErpClient
```

This demonstrates interface-driven design, dependency injection and
replaceable integration implementations.

---

# Synchronous ERP Integration

Example command:

```bash
docker compose exec php php bin/magento \
  integration:erp:send-order <order_id>
```

The Fake ERP can intentionally return HTTP `503` so downstream-system failures
can be studied safely.

---

# Asynchronous RabbitMQ Integration

Current architecture:

```text
Magento
   ↓
Publisher
   ↓
Topic
   ↓
RabbitMQ Exchange
   ↓
Binding
   ↓
Queue
   ↓
Consumer
   ↓
ERP
```

Main topic:

```text
businessapplications.erp.order.export
```

Publish an order:

```bash
docker compose exec php php bin/magento \
  integration:erp:queue-order <order_id>
```

Start the consumer:

```bash
docker compose exec php php bin/magento \
  queue:consumers:start businessapplications.erp.order.export \
  --max-messages=1
```

Magento message-queue configuration:

```text
communication.xml
    Topic and message contract

queue_publisher.xml
    Publisher transport / exchange

queue_topology.xml
    Exchange, binding and queue routing

queue_consumer.xml
    Consumer configuration
```

---

# Retry, Dead Letter Queue and Idempotency

The Fake ERP HTTP 503 scenario was used to study ACK/NACK, requeue,
transient failures and message loss when failure handling is absent.

The lab implements application-level retry routing with RabbitMQ TTL and
dead-letter routing back to the main queue. After the configured retry
limit, failed messages are routed to the DLQ for investigation.

```text
businessapplications.erp.order.export
businessapplications.erp.order.export.retry
businessapplications.erp.order.export.dlq
```

The HTTP ERP client sends an `Idempotency-Key` header using the Magento
order ID (for example, `magento-order-8`). The Fake ERP recognizes repeated
keys and avoids creating duplicate orders within its running process.
Its in-memory idempotency store is a learning implementation, not durable
production storage.

---

# Transactional Outbox Pattern

The order integration now separates storefront order placement from broker
availability. An outbox record captures the order export intent in MySQL;
a separate relay publishes pending records to RabbitMQ.

```mermaid
flowchart TD
    A[Magento order placement] --> B[MySQL order and outbox persistence]
    B --> C[Pending outbox record]
    C --> D[Outbox relay / Magento cron]
    D --> E[RabbitMQ main queue]
    D -->|Publish error| C
    E --> F[Order export consumer]
    F --> G[HTTP ERP client]
    G --> H[Fake ERP]
    F -->|Retryable failure| I[Retry queue]
    I -->|TTL / dead-letter routing| E
    F -->|Retry limit reached| J[DLQ]
```

## Implementation components

Within `BusinessApplications/IntegrationHub`:

- `etc/db_schema.xml`: outbox table definition.
- `etc/events.xml`, `Observer/`, `Plugin/`: order lifecycle integration.
- `Model/Outbox/`: outbox persistence and relay logic.
- `Console/Command/PublishOutboxCommand.php`: manual relay command.
- `Cron/`, `etc/crontab.xml`: scheduled relay execution.
- `etc/di.xml`: dependency injection configuration.

The outbox table is `integration_erp_outbox` and contains:

| Column | Purpose |
| --- | --- |
| `entity_id` | Outbox record identifier |
| `order_id` | Magento order identifier |
| `correlation_id` | Identifier used to trace the integration flow across systems |
| `status` | `pending` or `published` |
| `attempts` | Number of relay publication attempts |
| `last_error` | Most recent publication error |
| `created_at` | Record creation time |
| `updated_at` | Last update time |

A failed publication leaves the record pending and records the error.
A successful publication changes its status to published and clears the error.
Published means the relay completed publication, not that ERP processing
has completed. Broker publisher confirms and atomic rollback behavior require
separate verification before claiming production-grade delivery guarantees.

## Manual relay and outage recovery test

Run `setup:upgrade` after installing the updated module to create the table.
For an isolated manual test, temporarily disable automated cron execution
and ensure no consumer is running. Place a new storefront order and inspect
its pending outbox record:

```bash
docker compose exec db sh -c '
mysql -u magento -p"$MYSQL_PASSWORD" magento \
-e "SELECT * FROM integration_erp_outbox ORDER BY entity_id DESC LIMIT 3;"
'
```

Stop RabbitMQ and execute the relay:

```bash
docker compose stop rabbitmq
docker compose exec php php bin/magento integration:erp:outbox:publish
```

Verify that the record remains pending, attempts increases and last_error
contains the connection failure. Restore RabbitMQ:

```bash
docker compose start rabbitmq
docker compose exec rabbitmq rabbitmq-diagnostics -q check_running
```

Wait until the diagnostic succeeds before running the relay again:

```bash
docker compose exec php php bin/magento integration:erp:outbox:publish
```

Verify that the record is published, then run the consumer (assuming a
message is ready):

```bash
docker compose exec php php bin/magento \
  queue:consumers:start businessapplications.erp.order.export --max-messages=1
```

Inspect the ERP logs and queue state:

```bash
docker compose logs --tail=20 fake-erp
docker compose exec rabbitmq rabbitmqctl list_queues \
  name messages_ready messages_unacknowledged consumers
```

Restore any automated scheduling disabled for the manual test.

---

# Automated End-to-End Integration

## 1. Configure Magento consumer runner

Merge the following top-level entry into local `src/app/etc/env.php`.
Do not replace the existing configuration or commit this file.

```php
'cron_consumers_runner' => [
    'cron_run' => true,
    'max_messages' => 100,
    'consumers' => [
        'businessapplications.erp.order.export'
    ]
],
```

This lab restricts the cron consumer runner to the custom ERP consumer.
Other Magento consumers may be required in a production environment.

## 2. Configure host cron (WSL / Ubuntu)

Ensure the Linux cron service is running:

```bash
sudo service cron status
crontab -e
```

Add a per-minute entry, replacing `/home/<user>` with your actual Linux
home directory and adjusting the project path if needed:

```cron
* * * * * cd /home/<user>/projects/magento-lab && docker compose exec -T php php bin/magento cron:run --group=default >> /home/<user>/magento-cron.log 2>&1
* * * * * cd /home/<user>/projects/magento-lab && docker compose exec -T php php bin/magento cron:run --group=consumers >> /home/<user>/magento-cron.log 2>&1
```

The default group runs the outbox relay; the consumers group runs Magento's
consumer runner. Alternatively, a single cron entry invoking `cron:run`
without a group processes all configured groups. Use one approach, not both.
WSL and Docker must be running for host cron to execute successfully.

## 3. Validate automation

Place a storefront order without manually invoking the relay or consumer.
Allow time for Magento cron to schedule and execute its jobs. Inspect the
outbox table, RabbitMQ queue state and Fake ERP logs using the commands above.

Check successful outbox cron executions:

```bash
docker compose exec db sh -c '
mysql -u magento -p"$MYSQL_PASSWORD" magento \
-e "SELECT schedule_id, status, scheduled_at, executed_at
FROM cron_schedule
WHERE job_code = '\''businessapplications_erp_outbox_publish'\''
AND status = '\''success'\''
ORDER BY schedule_id DESC LIMIT 5;"
'
```

## Validated lab results

| Scenario | Observed result |
| --- | --- |
| Order placement | Order 8 persisted as pending, attempts 0 |
| RabbitMQ unavailable | Order 8 remained pending, attempts 1, connection error recorded |
| RabbitMQ restored | Order 8 published, attempts 2, error cleared |
| Consumer execution | ERP created order 8, HTTP 201; queues emptied |
| Automated outbox relay | Order 12 moved from pending to published without manual relay invocation |
| Automated consumer | ERP logs showed orders 9–12 created with HTTP 201; main, retry and DLQ queues were empty |

---

# Correlation IDs and Structured Logging

The integration propagates a common correlation ID across the order export lifecycle.

```mermaid
flowchart TD
    A[Magento order placement] --> B[Transactional outbox]
    B --> C[Outbox relay]
    C --> D[RabbitMQ main queue]
    D --> E[Order export consumer]
    E --> F[HTTP ERP client]
    F --> G[Fake ERP]
    E -->|Transient failure| H[Retry queue]
    H -->|TTL / DLX| D
    E -->|Retries exhausted| I[DLQ]
```

The same correlation ID is preserved across these stages.

## Implementation

- A correlation ID is generated and persisted with the outbox record.
- The outbox relay includes it in the RabbitMQ message payload.
- The consumer includes it in structured log context.
- The HTTP ERP client propagates it through the `X-Correlation-ID` header.
- The Fake ERP includes it in its logs.
- Retry and DLQ messages preserve the original correlation ID.
- Legacy messages without a correlation ID receive one during consumer processing.

## Correlation ID vs Idempotency Key

| Attribute | Purpose |
| --- | --- |
| Correlation ID | Trace a business operation across distributed systems |
| Idempotency key | Prevent duplicate business operations |
| RabbitMQ message ID | Identify an individual broker message |
| Order ID | Identify the Magento business entity |

A correlation ID remains consistent throughout the integration flow. It does
not itself provide idempotency.

## Failure simulation

The Fake ERP supports the following lab-only failure scenarios:

| Order ID range | Behaviour |
| --- | --- |
| 50300–50399 | Always returns HTTP 503 |
| 50400–50499 | Returns HTTP 503 for the first two attempts, then succeeds |
| Other order IDs | Normal successful processing, subject to idempotency |

The consumer allows three retries after the initial attempt, resulting in a
maximum of four processing attempts.

## Inspect integration logs

Magento structured logs:

```bash
docker compose exec php sh -c \
  'grep correlation_id var/log/system.log | tail -n 30'
```

Fake ERP logs:

```bash
docker compose logs --tail=100 fake-erp
```

RabbitMQ queue state:

```bash
docker compose exec rabbitmq rabbitmqctl list_queues \
  name messages_ready messages_unacknowledged consumers \
  | grep businessapplications
```

## Validated lab results

| Scenario | Observed result |
| --- | --- |
| End-to-end correlation | Order 13 retained the same correlation ID across outbox, consumer and ERP |
| Temporary ERP failure | Order 50423 succeeded on the third processing attempt |
| Persistent ERP failure | Order 50323 failed all four processing attempts and moved to DLQ |
| Retry correlation | Original correlation ID preserved across retries |
| DLQ correlation | Original correlation ID and failure reason preserved in DLQ payload |
| Retry delay | Approximately 10 seconds, plus processing and scheduling overhead |

## Production considerations

- Centralized log aggregation using platforms such as ELK, Splunk or New Relic.
- Distributed tracing using OpenTelemetry.
- Durable ERP idempotency storage.
- Failure classification and exponential backoff with jitter.
- Queue backlog monitoring and DLQ alerting.
- Sensitive information must not be exposed in integration logs.

Correlation IDs provide log correlation but do not replace full distributed tracing.

---

# Next Architecture Stages

1. Production-grade outbox reliability: transaction rollback verification,
   concurrent relay protection, publisher confirms and duplicate-safe delivery.
2. Durable ERP idempotency and transient vs permanent failure classification.
3. ~~Correlation IDs and structured logging.~~ Completed.
4. Queue-depth, outbox backlog and DLQ monitoring and alerting.
5. Multiple consumer scaling, backpressure and throughput.
6. Security and resilience.
7. Magento → Middleware → ERP architecture.

---

## Important Git Rule

Commit only custom code/configuration created for this lab.

Do NOT commit:

```text
.env
src/vendor/
src/var/
src/generated/
src/pub/static/
src/pub/media/
src/app/etc/env.php
database/runtime data
logs
```

Magento standard files obtained through `composer create-project` or dependency
files obtained through `composer install` should also not be maintained as part
of this learning repository.
