# laravel-backend-portfolio

Personal **Laravel 12 backend portfolio** by [khoirulyahya](https://github.com/khoirulyahya).

This repository proves backend + light DevOps skills through a runnable demo API (**OpsLedger**): B2B field-service work orders, invoicing, and sandbox payment webhooks — JWT auth, org-scoped RBAC, state machines, idempotent webhooks, queued jobs, Docker Compose, CI, and OpenAPI.

> **Clean-room statement:** Designed and implemented independently for portfolio use. It does not copy proprietary employer code.

## Problem

Field-service businesses need a backend to:

- Dispatch technicians to customer sites (work orders)
- Track job lifecycle with audit events
- Generate invoices when jobs complete
- Collect payments via a sandbox gateway with signed webhooks

OpsLedger models this domain with multi-tenant organizations, role-based permissions, and a JSON REST API suitable for mobile or SPA clients.

## Architecture

```mermaid
erDiagram
    organizations ||--o{ organization_user : has
    users ||--o{ organization_user : belongs
    roles ||--o{ organization_user : assigned
    roles ||--o{ permission_role : has
    permissions ||--o{ permission_role : grants
    organizations ||--o{ customers : owns
    organizations ||--o{ work_orders : owns
    customers ||--o{ work_orders : requests
    users ||--o{ work_orders : assigned
    work_orders ||--o{ work_order_events : logs
    work_orders ||--o{ attachments : has
    work_orders ||--o| invoices : generates
    customers ||--o{ invoices : billed
    invoices ||--o{ payments : receives
    payments ||--o{ payment_webhook_events : confirmed_by
    users ||--o{ user_sessions : tracks
    organizations ||--o{ activity_logs : audits
```

### Auth & webhook flow

```mermaid
sequenceDiagram
    participant Client
    participant API
    participant JWT
    participant Gateway
    participant Webhook

    Client->>API: POST /auth/login
    API->>JWT: Issue token
    JWT-->>Client: Bearer token

    Client->>API: POST /invoices/{id}/pay-session
    API->>Gateway: createPaySession()
    Gateway-->>Client: session_token

    Gateway->>Webhook: POST /webhooks/payments/sandbox
    Note over Webhook: Verify X-Signature (HMAC-SHA256)
    Note over Webhook: Dedupe via idempotency_key
    Webhook-->>Gateway: 200 processed
```

## Tech stack

| Layer | Choice |
|-------|--------|
| Framework | Laravel 12, PHP 8.2 |
| Auth | tymon/jwt-auth |
| Filtering | spatie/laravel-query-builder |
| Docs | dedoc/scramble → `/docs/api` |
| Storage | local fallback + S3/MinIO |
| Queue / cache | Redis |
| Tests | PHPUnit, SQLite in-memory |

## Quick start (local)

```bash
cd laravel-backend-portfolio
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

API base URL: `http://localhost:8000/api/v1`

OpenAPI docs: `http://localhost:8000/docs/api`

## Docker Compose

```bash
docker compose up --build
# App:      http://localhost:8000
# Mailpit:  http://localhost:8025
# MinIO:    http://localhost:9001 (minio / minio123)
# MySQL:    localhost:3307
```

First run inside the app container:

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan jwt:secret --force
docker compose exec app php artisan migrate --seed
```

Services: **app**, **worker**, **scheduler**, **mysql**, **redis**, **minio**, **createbuckets**, **mailpit**.

## Demo credentials

| Role | Email | Password |
|------|-------|----------|
| Owner | owner@example.test | Password123! |
| Dispatcher | dispatcher@example.test | Password123! |
| Technician | technician@example.test | Password123! |

Organization header (optional): `X-Organization-Id: 1`

## API overview

All responses use `{ "data": ..., "message": "..." }`. Lists include pagination meta.

### Auth (`/api/v1/auth`)

| Method | Path | Description |
|--------|------|-------------|
| POST | `/register` | Create user + personal org (owner) |
| POST | `/login` | JWT login (lockout after 5 fails / 15 min) |
| POST | `/refresh` | Refresh token |
| POST | `/logout` | Invalidate JWT |
| GET | `/me` | Current user + orgs |
| GET | `/sessions` | Active device sessions (max 3) |
| DELETE | `/sessions/{id}` | Revoke a session |

### Domain (auth + org middleware)

| Resource | Notes |
|----------|-------|
| `customers` | CRUD, org-scoped |
| `work-orders` | CRUD + `POST .../transition` |
| `attachments` | Upload to S3/local, show metadata |
| `invoices` | Index/show + `POST .../pay-session` |

### Work order transitions

```
open → assigned → in_progress → done
  ↘ cancelled ↙ (from open, assigned, in_progress)
```

Completing a work order (`done`) auto-creates a **draft invoice** in the same DB transaction.

### Webhooks

`POST /api/v1/webhooks/payments/sandbox`

- Header: `X-Signature` = HMAC-SHA256 of raw body using `PAYMENT_WEBHOOK_SECRET`
- Body: `{ "idempotency_key", "payment_id", "provider_reference" }`
- Duplicate `idempotency_key` returns `{ processed: false, reason: "duplicate" }`

### Health

- `GET /up` — Laravel built-in
- `GET /api/v1/health` — DB check + Redis soft-fail

## Roles & permissions

| Permission | Owner | Dispatcher | Technician |
|------------|:-----:|:----------:|:----------:|
| customers.manage | ✓ | ✓ | |
| work_orders.manage | ✓ | ✓ | |
| work_orders.execute | ✓ | ✓ | ✓ (assigned) |
| invoices.view | ✓ | ✓ | ✓ |
| invoices.pay | ✓ | ✓ | |

Policies enforce org membership via `X-Organization-Id` (defaults to first membership).

## Trade-offs

- **Single default org context** instead of full multi-org switching UI—keeps middleware simple; header overrides when needed.
- **Sandbox payment gateway**—no real PCI scope; webhooks demonstrate idempotency and HMAC verification patterns.
- **String enums** in DB rather than DB-native enums—for SQLite/MySQL portability in tests and Docker.
- **S3 with local fallback**—attachment uploads degrade gracefully when MinIO is unavailable.

## Security highlights

- JWT with refresh/logout invalidation
- Account lockout + delayed `UnlockUserJob`
- Max 3 concurrent device sessions
- Policy-based authorization per org
- Webhook HMAC verification + idempotency keys
- Rate limiting on API routes (60/min)
- Synthetic `@example.test` demo data only

## Skills demonstrated

- REST API design with consistent JSON envelopes
- RBAC with Laravel Policies
- State machine for work order lifecycle
- Transactional side effects (invoice on completion)
- Queue jobs (unlock, overdue reminders)
- Scheduled Artisan commands
- Feature + unit tests with RefreshDatabase
- Docker Compose multi-service setup
- GitHub Actions CI (Pint + PHPUnit)
- OpenAPI via Scramble

## Development

```bash
php artisan test
./vendor/bin/pint --dirty
php artisan opsledger:send-overdue-invoice-reminders
```

## License

MIT — portfolio/demo use.
