# PriceShare API

This directory contains the Laravel 12 JSON API used by the PriceShare React application. It implements Sanctum bearer-token authentication, email verification, password reset, two-factor login, price reports and comparisons, messaging, notifications, escalations, image uploads, dashboard data, and role-protected admin endpoints.

For the full project description, API reference, data model, local setup, configuration, and deployment notes, see the [project documentation](../README.md).

## Run locally

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

Configure MySQL in `.env` through `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` before seeding if an initial administrator is required.

The API base URL is `http://localhost:8000/api`. Run `php artisan test` for the PHPUnit suite.
