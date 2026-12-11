# Deploy InnoShop on Floo

[Floo](https://getfloo.com) hosts production web apps from a `Dockerfile` in
your repository and provisions the pieces around the app from one
`floo.app.toml`: managed Postgres, S3-compatible file storage, a queue
worker, scheduled jobs, secrets, and logs. This guide maps InnoShop's
self-hosted install (see the Quick Start in the README) onto that model.
Floo's own step-by-step for Laravel, including the reference `Dockerfile`,
is at <https://getfloo.com/docs/build/laravel>.

InnoShop is a public storefront with its own customer and admin sign-in, so
the app is deployed with `access_mode = "public"`: Floo's invite-only
gateway sign-in would block shoppers.

## 1. Add a Dockerfile

Follow the Floo Laravel guide's `Dockerfile` (Node stage for the asset
build, FrankenPHP for the app), with InnoShop's requirements:

- PHP >= 8.3 with the extensions from the README (bcmath, cURL, dom,
  fileinfo, libxml, OpenSSL, PDO, simplexml), plus `pdo_pgsql` for the
  managed Postgres database and `gd` for image handling.
- Build steps: `npm install && npm run build`, then
  `composer install --no-dev`.
- At container start, after Floo has injected the runtime environment:
  export `DB_URL` from the injected `DATABASE_URL` (InnoShop's
  `config/database.php` reads `DB_URL` for the `pgsql` connection), touch
  `storage/installed` once the database is seeded (step 4; the container
  filesystem is not kept between deploys, and `installed()` checks that
  lock file), run `php artisan optimize`, and serve on `0.0.0.0:$PORT`.
- Trust Floo's proxy headers (`trustProxies(at: '*')` in
  `bootstrap/app.php`) so asset URLs and redirects use `https://`.

## 2. Declare the app in floo.app.toml

```toml
[app]
name = "innoshop"
access_mode = "public"

[services.web]
type = "web"
path = "."
port = 8080
migrate_command = "php artisan migrate --force"

[services.worker]
type = "worker"
path = "."
port = 8081
command = "php artisan queue:work --tries=3"

[managed.default]
type = "postgres"

[managed.files]
type = "storage"

[cron.scheduler]
schedule = "* * * * *"
command = "php artisan schedule:run"
service = "web"
```

- `[managed.default]` provisions Postgres per environment (dev and prod
  get separate databases) and injects `DATABASE_URL`.
  `migrate_command` runs with the new image before traffic moves; a failed
  migration stops the deploy.
- `[managed.files]` provisions S3-compatible storage. Point InnoShop's
  `s3` disk at it (step 3): the local `storage/app` disk is lost on every
  deploy, so product images and uploads must not live there.
- The worker drains the database queue (`QUEUE_CONNECTION=database`, the
  `.env.example` default), so no Redis is required.
- The cron job runs Laravel's scheduler every minute, which drives
  InnoShop's scheduled tasks (visit aggregation, bot tagging, GeoLite2
  refresh, and the scheduler heartbeat in `CommonServiceProvider`).

## 3. Set environment variables

Set these as Floo secrets/env vars, not in git (`floo env set`, per
environment; the worker needs the same `APP_KEY` as the web service):

| Variable | Value |
| --- | --- |
| `APP_NAME` | `InnoShop` |
| `APP_ENV` | `production` |
| `APP_KEY` | generated once (`php artisan key:generate --show`), kept in your password manager |
| `APP_DEBUG` | `false` |
| `APP_URL` | your storefront URL, e.g. `https://innoshop.getfloo.app` |
| `DB_CONNECTION` | `pgsql` |
| `DB_PREFIX` | `inno_` (the installer's default table prefix) |
| `SESSION_DRIVER` / `CACHE_STORE` / `QUEUE_CONNECTION` | `database` (the `.env.example` defaults; sessions, cache, and jobs live in Postgres) |
| `FILESYSTEM_DISK` | `s3` |
| `AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY` / `AWS_DEFAULT_REGION` / `AWS_BUCKET` / `AWS_ENDPOINT` | from the Floo storage block's injected credentials |
| `LOG_CHANNEL` | `stderr`, so logs reach `floo logs` |

## 4. First deploy and seed

The web installation wizard only offers MySQL and SQLite, so on Floo the
database is prepared from the command line instead:

```bash
curl -fsSL https://getfloo.com/install.sh | bash
floo auth login
floo deploy
```

The first deploy creates the app and its Postgres database and runs the
migrations. Then seed once (framework data plus demo catalog; the seeder
also touches `storage/installed`):

```bash
php artisan db:seed --force
```

Run that as a one-off job in the web service's image, or temporarily as
the `migrate_command` for the first deploy only. Seeding is not
idempotent for a live store (several seeders truncate their tables), so
remove it from `migrate_command` afterwards; later deploys run migrations
only. Sign in to `/panel` with the seeded admin account and change its
password immediately.

## Notes

- Dev and prod are separate Floo environments with separate databases and
  storage; seed each one independently and set `APP_KEY` in both.
- Custom domains are declared in `floo.app.toml`; see the Floo Laravel
  guide, step 7. Keep `APP_URL` in sync for links built outside a request
  (queued mail, sitemaps).
- Floo offers a 7-day free trial.
