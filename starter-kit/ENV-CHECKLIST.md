# Laravel 12 .env checklist

## First local run

- [ ] Copy the repository root `.env.example` to `.env` if `.env` does not exist.
- [ ] Run `composer install`.
- [ ] Generate the app key once with `php artisan key:generate`.
- [ ] Set a local URL and choose an available port.
- [ ] Create `database/database.sqlite` if absent; use `DB_CONNECTION=sqlite` and leave `DB_DATABASE` unset for this project.
- [ ] Run `php artisan migrate --seed`.
- [ ] Run `php artisan config:clear` after changing settings.

```dotenv
APP_NAME="Beyond Syntax Demo"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8002
DB_CONNECTION=sqlite
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

The blank APP_KEY above is intentional: generate your own key. Use the complete repository root `.env.example` as your starting template; this snippet only highlights the relevant settings.

## Database-backed services

- [ ] Sessions, cache and queues use database tables; migrations create them.
- [ ] If a job stays pending, run its worker with the correct queue name.
- [ ] For this project's Queue demo: `php artisan queue:work database --queue=demo --tries=1 --timeout=30`.
- [ ] Restart long-running workers after code/configuration changes.

## Email

- [ ] `MAIL_MAILER=log` writes email locally, not to a real inbox.
- [ ] To deliver real messages, configure a supported mail transport and private credentials.
- [ ] Do not put real SMTP passwords in `.env.example`.

## Before sharing or deploying

- [ ] Share `.env.example`, never `.env`, app keys, tokens, database files or logs.
- [ ] Use `APP_ENV=production` and `APP_DEBUG=false` on a production host.
- [ ] Set `APP_URL` to the actual HTTPS address. This setting does not deploy the application or configure DNS.
- [ ] Keep the existing APP_KEY when moving an established application; changing it affects encrypted data and sessions.
- [ ] Point the web server to `public/`; never expose the project root.
- [ ] Grant only necessary runtime write permissions to `storage/` and `bootstrap/cache/`.
- [ ] Configure authentication, authorization and rate limits before exposing local demo endpoints.
- [ ] Run migrations deliberately, then use `php artisan config:cache` on deployment. Read environment variables through configuration; avoid direct env() calls in application logic after caching.
- [ ] Back up required persistent data; supervise the queue worker.

No Google, Instagram or Meta credentials are needed for this learning project.
