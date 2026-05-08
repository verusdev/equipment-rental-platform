# Equipment Rental Platform

Микросервисная платформа аренды оборудования на Laravel 11, PHP 8.3, PostgreSQL, RabbitMQ, Redis.

## Архитектура

```mermaid
graph TB
    subgraph Client
        FE[Frontend / Mobile]
    end

    subgraph Gateway
        GW[Nginx Gateway :8080]
    end

    subgraph "Auth Service"
        A[Auth API]
        ADB[(auth_db)]
        JWT[JWT Provider]
    end

    subgraph "Catalog Service"
        C[Catalog API]
        CDB[(catalog_db)]
        CC[Redis Cache]
        ML[Media Library]
    end

    subgraph "Booking Service"
        B[Booking API]
        BDB[(booking_db)]
        SM[State Machine]
        EX[EXCLUDE Constraint]
    end

    subgraph "Billing Service"
        BL[Billing API]
        BLDB[(billing_db)]
        IV[Invoice]
        WH[Webhook Handler]
    end

    subgraph Infrastructure
        RMQ[RabbitMQ]
        RED[(Redis)]
    end

    FE -->|HTTP| GW
    GW -->|/api/auth/*| A
    GW -->|/api/catalog/*| C
    GW -->|/api/bookings/*| B
    GW -->|/api/payments/*| BL

    A --- ADB
    A --- JWT

    C --- CDB
    C --- CC
    C --- ML

    B --- BDB
    B --- SM
    B --- EX

    BL --- BLDB
    BL --- IV
    BL --- WH

    B -->|booking.created| RMQ
    RMQ -->|booking.created| BL
    BL -->|payment.confirmed| RMQ
    RMQ -->|payment.confirmed| B
    BL -->|payment.failed| RMQ
    RMQ -->|payment.failed| B

    A -.->|cache| RED
    C -.->|cache| RED
    B -.->|cache| RED
    BL -.->|idempotency| RED
    BL -.->|queue| RMQ
    B -.->|queue| RMQ

    style GW fill:#e1f5fe
    style RMQ fill:#fff3e0
    style RED fill:#f3e5f5
    style A fill:#e8f5e9
    style C fill:#e8f5e9
    style B fill:#e8f5e9
    style BL fill:#e8f5e9
```

## Быстрый старт

```bash
# 1. Клонировать
git clone <repo> && cd servicearh

# 2. Настроить переменные
cp .env.example .env

# 3. Сгенерировать APP_KEY для каждого сервиса
for svc in auth catalog booking billing; do
    (cd services/$svc && php artisan key:generate)
done

# 4. Поднять инфраструктуру
make up

# 5. Запустить миграции
for svc in auth catalog booking billing; do
    make migrate SERVICE=$svc
done

# 6. Сид ролей (auth)
docker compose exec auth php artisan auth:seed-roles

# 7. Открыть
# API:    http://localhost:8080
# RabbitMQ: http://localhost:15672 (platform / platform_secret)
```

## Эндпоинты

### Auth Service (`/api/auth/*`)

| Method | Path | Auth | Описание |
|---|---|---|---|
| POST | `/api/auth/register` | ✗ | Регистрация |
| POST | `/api/auth/login` | ✗ | Вход |
| POST | `/api/auth/refresh` | ✗ | Обновление токена |
| GET | `/api/auth/me` | ✓ | Профиль |

### Catalog Service (`/api/catalog/*`, `/api/equipment/*`)

| Method | Path | Auth | Описание |
|---|---|---|---|
| GET | `/api/equipment` | ✗ | Список (пагинация + фильтрация) |
| GET | `/api/equipment/{slug}` | ✗ | Детали |
| GET | `/api/equipment/{id}/busy-slots` | ✗ | Занятые интервалы |
| GET | `/api/categories` | ✗ | Список категорий |
| POST | `/api/equipment` | ✓ | Создать оборудование |
| PUT | `/api/equipment/{id}` | ✓ | Обновить |
| DELETE | `/api/equipment/{id}` | ✓ | Удалить (soft) |

### Booking Service (`/api/bookings/*`)

| Method | Path | Auth | Описание |
|---|---|---|---|
| GET | `/api/bookings` | ✓ | Список броней |
| GET | `/api/bookings/{id}` | ✓ | Детали |
| POST | `/api/bookings` | ✓ | Создать бронь |

### Billing Service (`/api/payments/*`, `/api/invoices/*`)

| Method | Path | Auth | Описание |
|---|---|---|---|
| GET | `/api/invoices` | ✓ | Список инвойсов |
| GET | `/api/invoices/{id}` | ✓ | Детали инвойса |
| POST | `/api/payments/{id}/pay` | ✓ | Оплатить |
| POST | `/api/webhooks/payment` | ✗ | Вебхук платёжной системы |

## Схема событий

```mermaid
sequenceDiagram
    participant U as User
    participant GW as Gateway
    participant C as Catalog
    participant B as Booking
    participant BL as Billing
    participant RMQ as RabbitMQ

    U->>GW: POST /api/bookings
    GW->>B: Create booking (pending_payment)
    B->>C: GET /api/equipment (sync, cached)
    B->>RMQ: booking.created event
    B-->>U: 201 Created

    RMQ->>BL: ProcessBookingCreated listener
    BL->>BL: Create invoice (pending)

    U->>GW: POST /api/payments/{id}/pay
    GW->>BL: Mark invoice as paid
    BL->>RMQ: payment.confirmed event
    BL-->>U: 200 OK

    RMQ->>B: ProcessPaymentConfirmed listener
    B->>B: booking → confirmed
```

## EXCLUDE Constraint

Защита от overlapping бронирований на уровне PostgreSQL:

```sql
-- Требуется расширение btree_gist для GiST-индекса с =
CREATE EXTENSION IF NOT EXISTS btree_gist;

CREATE TABLE bookings (
    id uuid PRIMARY KEY,
    equipment_id uuid NOT NULL,
    starts_at timestamptz NOT NULL,
    ends_at timestamptz NOT NULL,
    -- ...
    CONSTRAINT bookings_no_overlap EXCLUDE USING gist (
        equipment_id WITH =,           -- одинаковое оборудование
        tsrange(starts_at, ends_at, '[)') WITH &&  -- пересекающиеся интервалы
    )
);
```

| Компонент | Описание |
|---|---|
| `btree_gist` | Расширение: позволяет `=` в GiST-индексе |
| `equipment_id WITH =` | Проверяет equality — constraint только для одного equipment |
| `tsrange(starts_at, ends_at, '[)')` | Полуоткрытый интервал `[start, end)` |
| `WITH &&` | Оператор overlaps — true при пересечении |

**Результат:** `SQLSTATE 23P01` при попытке вставить пересекающуюся бронь. Гарантируется на уровне БД, без race conditions.

## Идемпотентность

### Вебхук платежей

```
POST /api/webhooks/payment
{
    "idempotency_key": "wh_abc123",
    "invoice_id": "uuid",
    "status": "paid"
}
```

```php
// IdempotencyGuard (shared)
$acquired = Cache::add("idempotency:" . hash('sha256', $key), true, 86400);

if ($acquired) {
    // Process
} else {
    // Return 200 "Already processed"
}
```

### События BookingCreated

```php
// billing-svc listener
$this->idempotency->try("booking_created:{$booking->id}", function () use ($booking) {
    // Create invoice (only once)
});
```

Ключ: Redis `SETNX` с TTL 24 часа. Повторный вызов возвращает `false` → noop.

## State Machine бронирований

```
draft → pending_payment → confirmed → active → returned → closed
    ↓         ↓              ↓
cancelled   cancelled     cancelled
            expired
```

```php
// Booking::transitionTo(BookingStatus $new)
$booking->transitionTo(BookingStatus::Confirmed);
// → проверяет canTransitionTo(), increment version, save
```

## Тесты и QA

```bash
# Все тесты с coverage (min 80%)
for svc in auth catalog booking billing; do
    docker compose exec $svc ./vendor/bin/pest --coverage --min=80
done

# PHPStan level 8
for svc in auth catalog booking billing; do
    docker compose exec $svc ./vendor/bin/phpstan analyse --memory-limit=1G
done

# Laravel Pint
for svc in auth catalog booking billing; do
    docker compose exec $svc ./vendor/bin/pint
done

# Сгенерировать OpenAPI документацию
for svc in auth catalog booking billing; do
    docker compose exec $svc php artisan scribe:generate
done
```

## CI/CD

GitHub Actions при push/PR:

```yaml
jobs:
  test:   # Pest --coverage --min=80 для каждого сервиса
  lint:   # Pint + PHPStan level 8
  openapi # Генерация Scribe docs (только main)
```

Статус-бэджи в README обновляются автоматически.

## Структура проекта

```
servicearh/
├── docker-compose.yml           # 4 сервиса + 4 БД + RabbitMQ + Redis + Gateway
├── Dockerfile                   # Multi-stage (composer → node → production)
├── Makefile                     # up / down / migrate / test / logs / fresh
├── .github/workflows/ci.yml     # CI пайплайн
├── gateway/
│   └── nginx.conf               # CORS + rate limiting + маршрутизация
├── shared/                      # Общий пакет (symlink)
│   └── src/
│       ├── DTO/AbstractDTO.php
│       ├── Events/              # DomainEvent, EventPublisher, RabbitMQ publisher
│       ├── Idempotency/         # IdempotencyGuard
│       └── Actions/
└── services/
    ├── auth/                    # JWT auth, роли, users
    ├── catalog/                 # Equipment, categories, media, cache
    ├── booking/                 # Брони, state machine, EXCLUDE constraint
    └── billing/                 # Инвойсы, платежи, вебхуки, brick/money
```

## Переменные окружения

См. `.env.example` и `services/*/.env.example`. Ключевые:

| Переменная | Описание |
|---|---|
| `JWT_SECRET` | Секрет для JWT (auth-svc) |
| `RABBITMQ_USER/PASS` | Учётные данные RabbitMQ |
| `REDIS_PASSWORD` | Пароль Redis |
| `CATALOG_SERVICE_URL` | URL catalog-svc (booking-svc) |
| `*_DB` / `*_DB_USER` / `*_DB_PASS` | БД каждого сервиса |

## Команды Makefile

| Команда | Описание |
|---|---|
| `make up` | Поднять все контейнеры |
| `make down` | Остановить |
| `make build` | Пересобрать образы |
| `make migrate SERVICE=auth` | Миграции для сервиса |
| `make test SERVICE=auth` | Запустить тесты |
| `make logs SERVICE=auth` | Логи сервиса |
| `make shell SERVICE=auth` | Shell в контейнере |
| `make fresh` | Полный сброс + rebuild |
