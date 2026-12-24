# DDD Learner — A SaaS Billing Platform

A Laravel 11 project demonstrating **Domain-Driven Design with two truly isolated bounded contexts** communicating through domain events. Built as a learning exercise; rigorous enough to ship.

> **214 tests · 464 assertions · ~230ms full suite · 2 bounded contexts · 4 DDD layers · 0 Laravel imports in `Domain/`**

---

## What this is

A SaaS subscription billing platform inspired by Stripe Billing. Customers subscribe to plans, trials end, invoices are issued, payments succeed or fail, refunds get issued. The interesting part isn't *what* it does — it's *how* it's architected:

- **Strict 4-layer DDD** per bounded context: `Domain`, `Application`, `Infrastructure`, `UI`.
- **Two bounded contexts** that don't import each other's internals.
- **Cross-context communication via domain events** — no shared state, no synchronous calls.
- **Anti-corruption layer (ACL)** translating types at the context boundary.
- **Hexagonal architecture**: time, persistence, and event-dispatch are all injected ports.
- **CQRS-lite**: command/handler pattern for writes, query/view-model for reads.
- **~80% of the test suite runs in microseconds** because the domain layer has zero framework coupling.

---

## Context map

```mermaid
graph BT
    BP["Billing & Payments<br/><i>Core</i><br/>Invoices, payments, refunds"]
    Sub["Subscription<br/><i>Core</i><br/>Lifecycle, trials, state machine"]
    Id["Identity & Tenancy<br/><i>Generic</i><br/>Users, tenants, auth"]

    BP -.->|listens for<br/>TrialEnded| Sub
    Sub -->|TenantId| Id
    BP -->|TenantId| Id

    classDef core fill:#1e40af,stroke:#1e3a8a,color:#fff
    classDef generic fill:#6b7280,stroke:#4b5563,color:#fff
    class BP,Sub core
    class Id generic
```

**One-way knowledge flow**: Billing knows Subscription's *event contract* (and nothing else); Subscription doesn't know Billing exists.

---

## The keystone — cross-context event flow

When a subscription's trial ends, an invoice appears in Billing's database. **Without Subscription knowing Billing exists.**

```
Subscription::endTrial($now)
        │
        │  records TrialEnded event
        ▼
Application Handler pulls events
        │
        │  LaravelEventDispatcher
        ▼
   Laravel Event Bus (shared channel)
        │
        │  (listener registered in Billing's ServiceProvider)
        ▼
IssueInvoiceOnTrialEnded::handle()
        │
        │  ACL: translate Subscription's IDs → Billing's IDs
        │  Build IssueInvoiceCommand
        ▼
IssueInvoiceHandler::handle()
        │
        ▼
Invoice persisted · InvoiceIssued event dispatched
```

**Proven by:** [`tests/Feature/Integration/SubscriptionToBillingIntegrationTest.php`](tests/Feature/Integration/SubscriptionToBillingIntegrationTest.php)

```php
event(new TrialEnded(...));         // one line
$this->assertDatabaseCount('invoices', 1);   // proven
```

---

## Architecture

### Per-context structure

Each bounded context lives under `src/<ContextName>/` and follows the same 4-layer rule:

```
src/Subscription/
├── Domain/             # Pure PHP. No Laravel. No Eloquent. No Carbon.
│   ├── Aggregate/      # Subscription (full state machine)
│   ├── Entity/         # Plan
│   ├── ValueObject/    # Money, IDs, status enum
│   ├── Event/          # 5 domain events + interfaces
│   ├── Exception/      # Domain-specific exceptions
│   ├── Clock/          # Clock interface (port)
│   └── Repository/     # Repository interface (port)
│
├── Application/        # Thin orchestration
│   ├── Command/        # StartTrial, CancelSubscription
│   ├── Query/          # FindSubscriptionById + SubscriptionView read model
│   └── Handler/        # 3 handlers (2 commands + 1 query)
│
├── Infrastructure/     # Laravel-aware adapters
│   ├── Repository/     # Eloquent + In-memory implementations
│   ├── Event/          # Laravel + In-memory event dispatchers
│   ├── Clock/          # SystemClock + FrozenClock
│   ├── Persistence/    # Eloquent model (anemic, intentionally)
│   └── Laravel/        # Service provider
│
└── UI/                 # Delivery mechanisms
    └── Http/           # Controllers, form requests
```

`BillingAndPayments/` follows the exact same structure.

### The 4 layers, summarised

| Layer | Owns | Imports allowed |
|-------|------|------------------|
| **Domain** | Aggregates, VOs, domain events, interfaces | Standard PHP only |
| **Application** | Commands, queries, handlers | Domain (its own context) |
| **Infrastructure** | Repository impls, event dispatchers, ORM models | Domain, Application, Laravel, third-party libs |
| **UI** | Controllers, form requests | Application, Infrastructure (sparingly) |

The Domain layer of either context **could be lifted out and dropped into a Symfony / Slim / vanilla PHP project unchanged** — it has zero framework coupling.

---

## DDD concepts demonstrated (with file pointers)

| Concept | Where to look |
|---|---|
| **Aggregate Root with state machine** | [`src/Subscription/Domain/Aggregate/Subscription.php`](src/Subscription/Domain/Aggregate/Subscription.php) |
| **Aggregate with internal VO collection** | [`src/BillingAndPayments/Domain/Aggregate/Invoice.php`](src/BillingAndPayments/Domain/Aggregate/Invoice.php) |
| **Value Object (always-valid, immutable)** | [`src/Subscription/Domain/ValueObject/Money.php`](src/Subscription/Domain/ValueObject/Money.php) |
| **Typed-ID pattern** | [`src/Subscription/Domain/ValueObject/SubscriptionId.php`](src/Subscription/Domain/ValueObject/SubscriptionId.php) |
| **State as a first-class type (enum)** | [`src/Subscription/Domain/ValueObject/SubscriptionStatus.php`](src/Subscription/Domain/ValueObject/SubscriptionStatus.php) |
| **Domain event** | [`src/Subscription/Domain/Event/TrialEnded.php`](src/Subscription/Domain/Event/TrialEnded.php) |
| **Domain-specific exception** | [`src/Subscription/Domain/Exception/SubscriptionNotFoundException.php`](src/Subscription/Domain/Exception/SubscriptionNotFoundException.php) |
| **Repository pattern (port + adapter)** | [`src/Subscription/Domain/Repository/SubscriptionRepository.php`](src/Subscription/Domain/Repository/SubscriptionRepository.php) + [`src/Subscription/Infrastructure/Repository/EloquentSubscriptionRepository.php`](src/Subscription/Infrastructure/Repository/EloquentSubscriptionRepository.php) |
| **Clock as a port** | [`src/Subscription/Domain/Clock/Clock.php`](src/Subscription/Domain/Clock/Clock.php) + [`src/Subscription/Infrastructure/Clock/SystemClock.php`](src/Subscription/Infrastructure/Clock/SystemClock.php) |
| **Command + Handler (CQRS write)** | [`src/Subscription/Application/Command/StartTrialCommand.php`](src/Subscription/Application/Command/StartTrialCommand.php) + [`src/Subscription/Application/Handler/StartTrialHandler.php`](src/Subscription/Application/Handler/StartTrialHandler.php) |
| **Query + View (CQRS read)** | [`src/Subscription/Application/Query/SubscriptionView.php`](src/Subscription/Application/Query/SubscriptionView.php) + [`src/Subscription/Application/Handler/FindSubscriptionByIdHandler.php`](src/Subscription/Application/Handler/FindSubscriptionByIdHandler.php) |
| **Anti-corruption layer** | [`src/BillingAndPayments/Infrastructure/EventSubscriber/IssueInvoiceOnTrialEnded.php`](src/BillingAndPayments/Infrastructure/EventSubscriber/IssueInvoiceOnTrialEnded.php) |
| **Cross-context integration test** | [`tests/Feature/Integration/SubscriptionToBillingIntegrationTest.php`](tests/Feature/Integration/SubscriptionToBillingIntegrationTest.php) |

---

## Test pyramid

```
                    /\
                   /  \           Integration / E2E
                  /----\          ~25 tests · ~85ms
                 /      \
                /--------\        Application + Infrastructure (with DB)
               /          \       (a few of the above)
              /            \
             /--------------\     Domain unit tests (pure PHPUnit)
            /                \    ~180 tests · ~30ms
           /__________________\
```

**Run the whole suite:**

```bash
./vendor/bin/phpunit
```

```
............................................................... 63 / 214 ( 29%)
............................................................... 126 / 214 ( 58%)
............................................................... 189 / 214 ( 88%)
.........................                                        214 / 214 (100%)

Time: 00:00.232  Memory: 48.5 MB

OK (214 tests, 464 assertions)
```

Unit tests don't boot Laravel. The domain layer is testable in milliseconds because nothing inside `src/*/Domain/` ever imports `Illuminate\…`.

---

## HTTP API

Three endpoints, all protected by Sanctum bearer-token auth:

| Verb | Path | Behavior |
|------|------|----------|
| `POST` | `/api/subscriptions` | Start a trial subscription |
| `GET` | `/api/subscriptions/{id}` | Fetch the subscription view |
| `DELETE` | `/api/subscriptions/{id}` | Cancel the subscription |

The tenant comes from the signed-in user, never from the request. Another tenant's subscription returns 404, the same as one that doesn't exist.

Error mapping:

| Failure | HTTP status |
|---------|-------------|
| Validation error (bad input) | 422 |
| Domain rule violation (e.g., double-cancel) | 422 |
| Resource not found | 404 |
| User has no tenant | 403 |
| Missing/invalid token | 401 |

---

## Tech stack

- **PHP 8.2+** — readonly properties, enums, constructor property promotion, intersection types
- **Laravel 11** — used only at the boundary (UI + Infrastructure layers)
- **PHPUnit 11** — pure unit tests in `tests/Unit/`, integration in `tests/Feature/`
- **Sanctum** — API token authentication
- **SQLite (in-memory)** for tests, file-based for dev
- **Ramsey UUID v7** for sortable identity values

---

## Running it

```bash
# Install
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite

# Migrate
php artisan migrate

# Test
./vendor/bin/phpunit

# Serve
php artisan serve
```

---

## Known limitations & future work

Honest list — these are gaps that would close in a production version:

- **No register/login endpoints** — tests use `Sanctum::actingAs()`. The Identity & Tenancy bounded context exists in folder structure but isn't built out.
- **Invoice has no HTTP endpoints yet** — only reachable via the cross-context event subscriber. Adding `GET /api/invoices/{id}` would be mechanical (same pattern as Subscription's).
- **Hardcoded line price in the event subscriber** — `Money(2900, 'USD')` is a placeholder. A real system would query a Plan repository.
- **No real payment gateway** — `Invoice::pay()` and `::fail()` are domain transitions; integrating Stripe/PayPal would be an Infrastructure adapter behind a `PaymentGateway` port.
- **Tenant isolation is enforced in the application layer** — handlers compare the subscription's tenant with the signed-in user's. The database itself has no row-level rule.
- **No projection/read-model caching** — `SubscriptionView::fromAggregate()` loads the full aggregate. Fine for now; a real system would denormalise.

---

## Why this exists

Most "DDD in Laravel" tutorials stop at "look, I made a folder called `Domain/`" and proceed to put `extends Model` inside it. This project is the opposite — every line is a deliberate choice about layer separation, dependency direction, and bounded-context isolation.

If you're a senior engineer evaluating this: every concept above is implemented for a *reason*, and that reason is one I can defend in interview-grade detail. If something feels over-engineered, ask "is this *necessary*?" — and the answer usually is "for this project, no; for the lesson, yes."

---

## License

MIT.
