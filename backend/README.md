# Backend

Laravel 13 API, organised by feature under `app/Modules`. The health module is
the first module; add future feature-specific HTTP and application classes to
their own modules rather than introducing business behaviour here.

## Requirements and setup

PHP 8.3 or newer, Composer 2, the Laravel-required PHP extensions (including
ctype, cURL, DOM, fileinfo, filter, hash, mbstring, OpenSSL, PCRE, PDO, session,
tokenizer and XML), and `pdo_pgsql` for PostgreSQL. Tests also need `pdo_sqlite`.
PostgreSQL must be reachable using the configured connection.

```sh
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```

The example uses Compose's `db` hostname. For a server run directly on the
host, set `DB_HOST` to the reachable PostgreSQL hostname. Replace the local-only
password, and configure the database before running `php artisan migrate`.

`GET /api/v1/health` returns HTTP 200 and `{"status":"ok"}`. This is a
**liveness** check, not a database or dependency readiness check. The Vue
frontend can use an API base URL pointing to the backend origin and request
`/api/v1/health`.

The Pacient CRUD API is documented in [`docs/pacient.md`](docs/pacient.md).
Run `php artisan migrate --seed` to create the `people` table and load example
records.

CORS defaults to `http://localhost:5173`; set `FRONTEND_ORIGINS` to a
comma-separated list of exact frontend origins (including scheme and port).
Cookie credentials are disabled; only explicitly listed origins are allowed.

Run `php artisan test`, or `php artisan test --filter=HealthTest` for the
focused API tests. Run `vendor/bin/pint --test` to check PHP style.

For production, set `APP_ENV=production`, `APP_DEBUG=false`, a securely
generated `APP_KEY`, the public `APP_URL`, database credentials and exact
frontend origins. Use HTTPS, appropriate trusted proxy settings, and database
TLS where needed. Install with `composer install --no-dev --optimize-autoloader`
and cache configuration/routes after environment configuration is in place.
Ensure `storage` and `bootstrap/cache` are writable by the application.
