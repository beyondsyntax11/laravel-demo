# COUNT and ORDER examples

These examples accompany the Beyond Syntax COUNT and ORDER Reels. They are part of the same Laravel project as the N+1 and Queue demos.

## Install/update

```shell
composer install
php artisan config:clear
php artisan route:clear
php artisan migrate --seed
```

For a fresh download, first follow SETUP.md to create `.env`, the SQLite database and application key.

## COUNT: count rows without loading Post models

```shell
php artisan demo:count
```

The command chooses a seeded user who has posts and compares:

```php
$user->posts()->get()->count(); // Fetches all related Post models, then counts.
$user->posts()->count();        // Database aggregate, no Post models loaded.
```

The result depends on that user's seeded posts. This is about avoiding unnecessary data loading, not always reducing the number of queries: both examples use a query. If a relationship collection is already loaded and needed for other work, counting the collection is fine. For counts across many parent models, consider `withCount('posts')` instead of adding one count query per user.

Source: app/Console/Commands/CountDemo.php and User::posts().

## Artisan: inspect the local database

```shell
php artisan db:show
```

This displays database and table details. Use your local demo database for recording; avoid displaying production connection information.

## ORDER: a repeated request returns the same order

This is an isolated local demo, **not a payment integration**. The server's example catalog contains `laravel-guide` priced at 49900 paise (INR 499). No money is charged.

Start the demo on port 8002 so it doesn't conflict with Instagram automation:

```shell
php artisan serve --host=127.0.0.1 --port=8002
```

### Git Bash / macOS / Linux

Send this request twice with the same key and body:

```shell
curl -i -X POST http://127.0.0.1:8002/demo/orders \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: my-purchase-001' \
  -d '{"sku":"laravel-guide","quantity":1}'
```

### PowerShell

Run twice:

```powershell
$headers = @{ 'Idempotency-Key' = 'my-purchase-001'; Accept = 'application/json' }
$body = @{ sku = 'laravel-guide'; quantity = 1 } | ConvertTo-Json
Invoke-RestMethod -Method Post -Uri 'http://127.0.0.1:8002/demo/orders' -Headers $headers -ContentType 'application/json' -Body $body
```

Expected:

- First request: HTTP 201, `Idempotency-Replayed: false`.
- Repeat with same key and body: HTTP 200, `Idempotency-Replayed: true`, identical order body/ID.
- Same key with a different quantity: HTTP 409; the existing order isn't changed.
- A new key represents a new purchase and creates another order.
- Missing key or invalid input: HTTP 422.

The client creates a key once per intended purchase and reuses it on retries. The database enforces a UNIQUE constraint on the key. `firstOrCreate` uses that constraint when requests race; a separate exists-then-insert check alone is insufficient. The request hash compares normalized SKU and integer quantity. Prices are calculated on the server, not accepted from the caller.

### Boundaries of this demo

This route disables CSRF checks to make local JSON/curl testing simple. It has no user authentication and must not be exposed as a production checkout. Production needs authentication and authorization, user/operation-scoped keys, rate limiting, a deliberate key-retention policy and robust error handling. Database/network failures may still require clients to retry with the same key. For actual payments, use the payment provider's idempotency mechanism as well, and design transactions/outbox/state transitions around external side effects. Creating one local order does not guarantee exactly-once payment processing.

Keys are retained in this demo database and do not automatically expire.

Source: IdempotencyDemoController.php, DemoOrder.php and the demo_orders migration.

## Tests

```shell
php artisan test
```

Tests cover equal replay bodies, a single stored order, changed-payload conflict, input validation, distinct purchase keys and the COUNT command. They do not call a payment provider or prove production network behavior.
