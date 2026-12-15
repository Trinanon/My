# Welcome Dashboard

Local development uses Laravel with SQLite. In PowerShell, from the project folder:

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite }
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Open `http://127.0.0.1:8000`, then sign up and log in. To promote an existing account to Admin:

```powershell
php artisan make:admin username
```

## Project layout

- `routes/web.php` defines the web routes.
- `app/Http/Controllers` handles requests; `app/Models` holds the database models.
- `resources/views` contains the Blade pages; `resources/js` and `resources/css` contain Vite source assets.
- `public/js` and `public/css` contain browser assets served directly by Laravel.
- `database/migrations` defines the schema, and `tests/Feature` covers user flows.
- `Dockerfile.vercel` and `vercel.json` configure the Vercel deployment.

## Git workflow

Create a short-lived branch for each change, then open a pull request into `main`. Use **Squash and merge** for pull requests so each completed change appears as one readable commit in the Git graph. Merges to `main` run the Laravel workflow and trigger the Vercel deployment.

The database is `database\database.sqlite`. Passwords are hashed and cannot be viewed, including by Admin. Riot passwords are not collected or stored on the Riot IDs page; saved Riot IDs open their public Tracker profile. The Save IDs page stores passwords encrypted with `APP_KEY`; Name#Tag is optional, entries can be edited, and viewing a password requires your website login password. Revealed passwords are hidden again after 30 seconds and can be copied while visible. Protect `APP_KEY` because losing or rotating it makes saved passwords unreadable. Drag account cards up or down to change their saved order. Current Rating is fetched from [ugiAPI](https://api.ugilabs.com) only when Refresh Rank is clicked; the result stays in SQLite until the next manual refresh. Configure `UGILABS_API_KEY` in `.env` and keep it private.

## Deploy to Vercel

Vercel uses the Container Runtime for this Laravel app via `Dockerfile.vercel`; `vercel.json` forces that framework preset instead of the static Vite preset. The runtime and locked dependencies require PHP 8.4.1 or newer. The Container Runtime is currently in beta. Connect this repository to Vercel and deploy from the repository root.

Vercel's function filesystem is ephemeral, so production must use a hosted PostgreSQL database; the local SQLite database is not deployed or copied, and the production database starts empty. If migrating saved credential rows, migrate the data separately and keep the original `APP_KEY` so encrypted passwords remain readable. Add a PostgreSQL connection string as `DB_URL` in Vercel's environment variables, and set:

- `APP_KEY` to one persistent key generated with `php artisan key:generate --show`
- `APP_URL` to the deployed HTTPS URL
- `DB_URL` to the hosted PostgreSQL connection string
- `UGILABS_API_KEY` if Refresh Rank should be enabled

The container sets production mode, PostgreSQL, database-backed sessions/cache, stderr logging, and compiled Blade views under `/tmp`. Run `php artisan migrate --force` once against the hosted database before using the app. Do not put database credentials or `APP_KEY` in the repository.
