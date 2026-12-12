# Laravel N+1 demo — source code for the Reel

This standalone Laravel 12 project runs on PHP 8.2–8.5 with Composer and SQLite. It needs no Google credentials, MySQL server, Node installation, or frontend build.

## Already installed on this computer

```powershell
cd 'D:\code videos\laravel-demo'
php artisan demo:queries --posts=5
php artisan serve
```

Open http://127.0.0.1:8000 for a JSON comparison containing post titles, author names, query counts, and SQL. This is an educational API/CLI example, not a designed frontend.

## Set up the ZIP on another computer

Extract it, open a terminal in the folder containing `artisan`, and install PHP 8.2+ and Composer if needed. Enable `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `dom`, `xml`, `curl`, and the usual Laravel PHP extensions.

On Windows:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\setup.ps1
php artisan serve
```

Or use these commands on any OS:

```shell
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan demo:queries --posts=5
php artisan serve
```

The default `.env.example` selects SQLite. Leave `DB_DATABASE` unset so Laravel uses `database/database.sqlite`. Seeding can be repeated without duplicating the sample records.

## Try the examples

| Address / command | What it shows |
| --- | --- |
| `/` | Both versions, five posts each |
| `/demo/lazy?posts=5` | N+1: one posts query plus five author queries |
| `/demo/eager?posts=5` | Eager loading: one posts query plus one authors query |
| `/?posts=100` | Same comparison for 100 posts |
| `php artisan demo:queries --posts=100` | A compact terminal comparison |

Request JSON with `Accept: application/json` when testing invalid parameters. Valid post limits are 1–100.

## The fix

```php
// Post model
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

// Load the authors before accessing the relationship in a loop.
$posts = Post::with('user')->get();

foreach ($posts as $post) {
    echo $post->user->name;
}
```

See `app/Services/QueryDemo.php` for both measured examples, `app/Models/Post.php` for the relationship, and `database/seeders/DatabaseSeeder.php` for the sample data. The service uses fresh model instances for each comparison and captures queries after the relationship has been accessed.

Automatic eager loading and lazy-loading prevention are intentionally not enabled in this demo. Only the posts/author queries inside each measurement are counted; framework startup, sessions, and seeding are excluded. This example has authors for every post. Different relationships, global scopes, pagination, or other application queries can change the count. For real large lists, use pagination instead of loading every post.

## Verify

```shell
php artisan test
```

Tests use a separate in-memory SQLite database. They verify query counts, identical returned data, input validation, and repeatable seeding.

## Share the code

Send `laravel-n-plus-one-code.zip` to viewers who request the code. It contains application source, a dependency lock file, setup instructions, and tests. Recipients install dependencies with Composer; it does not contain the local `.env`, database, Google credentials, or video assets.
