# Beyond Syntax Laravel 12 starter guide

Start here for the carousel's START resource. This repository is a working Laravel 12 learning project with N+1, Queue, COUNT and ORDER examples. This folder provides a practical folder map and an environment checklist for it, not a separate authentication or production application boilerplate.

## Run the project

Follow `../SETUP.md` from the repository root. Windows users can run `setup.ps1`. PHP 8.2+, Composer and SQLite extensions are required. Node.js is not needed for the supplied CLI/JSON demos.

## Folder structure

```text
laravel-demo/
  app/
    Console/Commands/      Artisan commands: demo:queries, demo:queue, demo:count
    Http/Controllers/      Handle incoming HTTP requests and responses
    Jobs/                  Background tasks, such as SendDemoWelcomeEmail
    Models/                Eloquent models and relationships
    Services/              Reusable application logic, such as QueryDemo
  bootstrap/app.php        Application bootstrapping and middleware configuration
  config/                  Service, database, mail and queue configuration
  database/
    migrations/            Versioned database schema
    factories/             Model data factories for tests and sample records
    seeders/               Repeatable sample data
    database.sqlite        Local runtime data; do not publish it
  public/                  Web server document root
  resources/views/         Blade templates, if your project renders HTML
  routes/web.php           HTTP routes
  storage/                 Runtime logs, caches and generated files
  tests/                   Automated feature and unit tests
  .env.example             Shareable configuration template
  .env                     Private machine-specific settings; never commit
  composer.json            PHP dependencies and project commands
  SETUP.md                 Installation and N+1/Queue instructions
  WEEKLY-EXAMPLES.md        COUNT and ORDER walkthroughs
```

## Which file should I change?

- New HTTP URL: `routes/web.php`, then a controller.
- Database entity or relationship: `app/Models` and a migration.
- Slow background work: a job in `app/Jobs`, dispatched to a real queue connection.
- Reusable logic: a service class when it keeps controllers/jobs simpler.
- Console operation: an Artisan command in `app/Console/Commands`.
- New behavior: add a meaningful test under `tests`.

Use `ENV-CHECKLIST.md` before starting and before deploying. The local-only example routes are educational and are not a secure production checkout.
