# Beyond Syntax: Laravel Reel examples

Working Laravel 12 examples for the Beyond Syntax Reels, all in this repository:

1. **N+1 queries:** compare lazy loading with eager loading.
2. **Queues:** compare a blocking welcome-email task with a background job.
3. **COUNT:** compare loading Post models with counting directly in the database.
4. **ORDER:** explore how an idempotency key prevents duplicate demo orders.

For the COUNT Reel, follow the setup below, run `php artisan demo:count`, and see [WEEKLY-EXAMPLES.md](WEEKLY-EXAMPLES.md) for the code and explanation.

Requirements: PHP 8.2+ with Laravel extensions, Composer, and SQLite (`pdo_sqlite` and `sqlite3`). No Google credentials, Meta credentials, Node build or MySQL is needed. These are educational CLI/JSON examples.

## Setup on Windows

Open a terminal in the project folder:

```powershell
cd 'D:\code videos\laravel-demo'
powershell -NoProfile -ExecutionPolicy Bypass -File .\setup.ps1
```

The script installs dependencies, creates `.env` and the SQLite file if absent, generates an app key if needed, migrates, seeds sample posts, and runs the N+1 comparison. It preserves an existing `.env`.

## Setup on any OS

```shell
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
```

For a fresh installation, generate the key once. Do not regenerate a key on a deployed app that already uses encrypted data.

The supplied `.env.example` uses:

```dotenv
DB_CONNECTION=sqlite
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

Leave `DB_DATABASE` unset to use `database/database.sqlite`. If you change settings, run `php artisan config:clear`. The log mailer writes email contents locally; it does **not** deliver email to a real inbox. Keep logs and `.env` private.

## Solution 1: N+1 queries

Run:

```shell
php artisan demo:queries --posts=5
php artisan demo:queries --posts=100
```

Expected results:

| Posts | Lazy loading | Eager loading |
| --- | --- | --- |
| 5 | 6 queries | 2 queries |
| 100 | 101 queries | 2 queries |

Both examples return identical titles and author names. First, Laravel fetches the posts. Lazy loading then fetches each post's author separately. Eager loading fetches the required authors together.

```php
// The Post model defines a belongsTo(User::class) relationship named user.
// Before: accessing user in the loop triggers additional queries.
$posts = Post::limit(5)->get();

// After: load the authors before the loop.
$posts = Post::with('user')->limit(5)->get();

foreach ($posts as $post) {
    echo $post->user->name;
}
```

### Optional JSON API

```shell
php artisan serve --host=127.0.0.1 --port=8002
```

Port 8002 avoids the Instagram automation app on port 8000.

- `http://127.0.0.1:8002/`: both versions, five posts.
- `http://127.0.0.1:8002/demo/lazy?posts=5`: lazy version.
- `http://127.0.0.1:8002/demo/eager?posts=5`: eager version.
- `http://127.0.0.1:8002/?posts=100`: larger comparison.

Valid post limits are 1-100. SQL and query counts are included for learning. Repeat `php artisan db:seed` if sample posts are missing; the seeder does not duplicate sample records.

Key files: `app/Models/Post.php`, `app/Services/QueryDemo.php`, `app/Http/Controllers/QueryDemoController.php`, `app/Console/Commands/CompareQueries.php`.

## Solution 2: Laravel Queue welcome email

This CLI example isolates the same slow-email work from the Reel's signup concept. It creates a demo request record, not a real user registration or authentication system. The job simulates two seconds of work and generates a welcome email using Laravel Mail.

### A. Blocking version

```shell
php artisan demo:queue sync --email=student@example.com
```

The caller waits for the job and email to finish. Output shows `completed` and the elapsed caller time. Expect at least about two seconds, plus application and mail overhead.

### B. Background version

First stop any **demo** worker so you can observe the pending state. The separate Instagram automation worker can stay running.

```shell
php artisan demo:queue queued --email=student@example.com
php artisan demo:queue status
```

The caller returns after inserting the job into the database queue. The run remains `pending` until a worker processes it. This command explicitly uses the `database` connection and the `demo` queue, even if the global default is `sync`.

In a second terminal, from **this laravel-demo folder**, run:

```shell
php artisan queue:work database --queue=demo --tries=1 --timeout=30
```

The worker remains running and processes future demo jobs. Alternatively, process the currently queued jobs and exit:

```shell
php artisan queue:work database --queue=demo --stop-when-empty --tries=1 --timeout=30
```

Then inspect the run:

```shell
php artisan demo:queue status
php artisan demo:queue status --id=2
```

Use the actual run ID printed by your command. The status should now be `completed`, with a completion time. The email appears in `storage/logs/laravel.log` with subject `Beyond Syntax: Laravel Queue demo`.

### What changed in the code?

```php
// Blocking: the caller performs the work before returning.
Bus::dispatchSync(new SendDemoWelcomeEmail($run->id));

// Queued: a worker performs the work after dispatch.
Bus::dispatch(
    (new SendDemoWelcomeEmail($run->id))
        ->onConnection('database')
        ->onQueue('demo')
);
```

`SendDemoWelcomeEmail` implements `ShouldQueue`. The command measures caller time; it does not claim that email itself becomes faster. A database-backed queue and a running worker make the queued version asynchronous. The `sync` queue driver alone would still block.

Key files:

- `app/Jobs/SendDemoWelcomeEmail.php`: simulated task, Laravel email and completion update.
- `app/Console/Commands/QueueDemo.php`: sync/queued comparison and status command.
- `app/Models/QueueDemoRun.php`: request status.
- `database/migrations/2026_12_13_000001_create_queue_demo_runs_table.php`: demo history.
- `database/migrations/0001_01_01_000002_create_jobs_table.php`: Laravel queue tables.

### Troubleshooting and practical limits

- **Pending forever:** start the worker from this folder with `--queue=demo`.
- **No real email received:** `MAIL_MAILER=log` is intentional. Configure a real supported mail transport to deliver actual emails.
- **Failed task:** inspect `php artisan queue:failed` and the local log. Review delivery before retrying with `php artisan queue:retry JOB_ID`.
- **Code or settings changed:** restart long-running workers with `php artisan queue:restart`, then start the worker command again.
- **Duplicate delivery:** completed jobs are skipped on replay. A crash after email delivery but before saving completion can still cause a duplicate if manually retried. The sample does not guarantee exactly-once email delivery.
- **Production:** remove the artificial sleep; use a supervised worker, appropriate database, real mail provider, monitoring and a deliberate retry policy. Save business data before dispatching, or use after-commit dispatch inside transactions.

## Tests

```shell
php artisan test
```

Tests verify query counts/data equality, validation, pending database jobs, email handling, and skipping already-completed work. Tests use an isolated in-memory database and mocked email; they send no real email.

## Sharing the source

Share the source ZIP or repository. Exclude `.env`, credentials, `vendor`, runtime SQLite databases and logs. Viewers run Composer and the setup commands above. The Instagram automation project is separate and is not required to run either example.

## COUNT and ORDER Reels

This project also includes the COUNT aggregate example and ORDER idempotency example. See [WEEKLY-EXAMPLES.md](WEEKLY-EXAMPLES.md) for complete commands, curl/PowerShell requests, replay behavior and production boundaries.

```shell
php artisan demo:count
php artisan db:show
```
