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
│   └── mysql/
│       └── my.cnf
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

# Failure Handling Learned

The Fake ERP 503 scenario was used to understand:

- Ready messages
- Unacked messages
- ACK
- Reject / NACK
- Requeue
- Consumer failure
- Message loss without DLQ
- Retry/backoff requirements
- Dead Letter Queue requirements

A simple application-level retry implementation was created for learning.

It is NOT the final production architecture.

---

# Next Architecture Stages

The next exercises are:

1. Broker-oriented retry/backoff architecture
2. Retry queues
3. Dead Letter Queue (DLQ)
4. Transient vs permanent failure handling
5. Idempotency
6. Duplicate-message protection
7. Consumer crash/redelivery scenarios
8. Correlation IDs and structured logging
9. Queue-depth / DLQ monitoring
10. Multiple consumer scaling
11. Security and resilience
12. Magento → Middleware → ERP architecture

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
