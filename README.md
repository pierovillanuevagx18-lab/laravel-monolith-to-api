# Laravel Monolith to API

[![CI](https://github.com/pierovillanuevagx18-lab/laravel-monolith-to-api/actions/workflows/ci.yml/badge.svg)](https://github.com/pierovillanuevagx18-lab/laravel-monolith-to-api/actions/workflows/ci.yml)

How to replace a legacy Laravel controller with a clean REST API while old clients keep working. The same tests run against the old and the new code, and a switch moves traffic between them.

**Stack:** PHP 8.3+, Laravel 13, MySQL or SQLite, PHPUnit, PHPStan, GitHub Actions.

## The starting point

[`saveOld()`](app/Http/Controllers/Legacy/OrderController.php) is a sample I wrote to look like code many teams inherit:

- Validation, prices, stock and SQL live in one method.
- Every answer is a 200, even the errors.
- Nothing is in a transaction, so **a rejected order can still take stock**.
- Two simultaneous orders can sell the same unit.

## The migration, step by step

1. **Pin the current behavior.** [`LegacyContractTest`](tests/Feature/LegacyContractTest.php) records what clients rely on: messages, formats and rounding, however odd.
2. **Extract the rules.** [`CreateOrder`](app/Actions/CreateOrder.php) knows about orders and nothing about HTTP. It uses one transaction and locks the products it sells.
3. **Publish the new API.** `/api/v1/orders` adds validation per field, real status codes and amounts in cents.
4. **Adapt the old endpoint.** `/save_order` keeps its address and its answers, but `saveNew()` runs the new rules.
5. **Move the switch.** `ORDERS_USE_NEW_CODE=true` activates it, and `false` is the rollback.
6. **Delete `saveOld()`** when nobody needs the way back.

```mermaid
flowchart LR
    O[Old clients] --> S["/save_order"]
    N[New clients] --> V["/api/v1/orders"]
    S -- switch off --> L[saveOld]
    S -- switch on --> A[saveNew adapter] --> C[CreateOrder]
    V --> C
    C --> D[(Database)]
    L --> D
```

## Before and after

| | Old | New |
|---|---|---|
| Address | `POST /save_order` | `POST /api/v1/orders` |
| Success | `200 {"ok": 1, "id": 7, "total": "42.40"}` | `201`, the full order and a `Location` header |
| Not enough stock | `200 {"ok": 0, "error": "..."}` | `422 {"message": "..."}` |
| A failure halfway | Stock is lost | Nothing is saved |
| Two orders at once | Can oversell | The second one waits |

**One difference is on purpose:** with the switch on, a rejected order no longer takes stock. That is a bug fix, and its test says so.

## Run it

You need PHP 8.3 or later and Composer.

```bash
composer install
composer run setup
php artisan serve
```

```bash
curl -i http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email": "ana@example.com", "coupon": "WELCOME10", "items": [{"product_id": 1, "quantity": 2}]}'
```

## Tests

```bash
php artisan test
vendor/bin/phpstan analyse
```

CI runs them on SQLite and MySQL. SQLite ignores row locks, so MySQL is the one that matters for `lockForUpdate`.

## Limits

- **There is no login.** Anyone with an order number can read that order. A real API needs authentication and a policy.
- **The tests do not run two orders in parallel.** They prove the transaction, not the lock.

## AI-assisted development

I built this project with Claude as a coding agent. The code, tests and documentation were generated with it, and the automated tests above check the behavior.

## Resumen en español

Muestra cómo pasar un controlador antiguo de Laravel a una API REST sin afectar a los clientes actuales. Las mismas pruebas corren contra el código viejo y el nuevo, y un interruptor permite activar el cambio o volver atrás.
