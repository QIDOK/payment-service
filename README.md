# payment-service

Payment processing microservice: pluggable providers, payment lifecycle,
signed webhooks, refunds, idempotent API.

Pet project. The idea is to model the payment flow I usually build for
marketplaces: a single integration point on our side and interchangeable
acquiring providers behind it.

## Stack

- Laravel 13, PHP 8.3+
- PostgreSQL, Redis (queues/cache)
- PHPUnit, larastan, pint

## Providers

Sandbox implementations of YooKassa-style and Robokassa-style APIs.
Behaviour is deterministic so the whole lifecycle can be tested without
real acquiring.

## Quickstart

```bash
cp .env.example .env
docker compose up -d
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

## API

```
POST   /api/v1/payments
GET    /api/v1/payments/{id}
POST   /api/v1/payments/{id}/cancel
POST   /api/v1/payments/{id}/refunds
POST   /api/v1/webhooks/{provider}
```

More docs will appear as the service grows.
