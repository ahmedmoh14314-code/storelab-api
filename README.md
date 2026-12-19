# StoreLab API

A small e-commerce REST API built with Laravel 13 and MySQL.

It covers the core of an online store: token authentication, a product catalogue with admin permissions, a cart, and a checkout that checks stock and updates inventory inside a database transaction. The React storefront and admin panel live in [storelab-frontend](https://github.com/ahmedmoh14314-code/storelab-frontend).

## Features

- **Authentication:** Registration, login, logout, and password reset using Laravel Sanctum.
- **Products & Categories:** Browse products and manage the catalog, including product image uploads, with admin permissions.
- **Demo data:** A seeder that fills the store with 36 products, 8 categories and demo accounts.
- **Shopping Cart:** Add, update, and remove products from the cart.
- **Checkout:** Stock validation, order creation, and inventory updates using database transactions.
- **Orders:** Customers can track their orders, while admins can manage order statuses.
- **Testing:** Feature tests covering checkout, inventory, permissions, and password resets.

## Tech Stack

PHP 8.4.1+ · Laravel 13 · MySQL · Laravel Sanctum · PHPUnit

## Getting Started

1. Clone the repository and run `composer install`.
2. Copy `.env.example` to `.env` and generate the key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   The example file uses **SQLite**, so no database server is needed. To use MySQL instead, set the `DB_*` values in `.env`.
3. Create the tables and load the demo store (accounts, categories, products and images):
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
4. Start the server with `php artisan serve`.

The API runs locally at `http://127.0.0.1:8000/api`.

Protected endpoints require a Bearer token.

## Running with Docker

The Docker setup runs StoreLab with **Nginx → PHP-FPM 8.4 → MySQL 8.4**. It needs only Docker Desktop
(no local PHP or MySQL).

| Service | Role |
| --- | --- |
| `web` | Nginx, published at `http://localhost:8080` |
| `app` | Laravel on PHP-FPM (production dependencies, OPcache) |
| `mysql` | MySQL 8.4, internal only, data kept in the `mysql-data` volume |
| `test` | PHPUnit runner, started only on demand |

1. Create the two Docker environment files and fill in the secrets (both are git-ignored):
   ```bash
   cp .env.docker.example .env.docker          # Laravel settings (app and test only)
   cp .env.docker.db.example .env.docker.db    # database credentials (the only file MySQL receives)
   docker compose build app
   docker compose run --rm --no-deps app php artisan key:generate --show   # paste into APP_KEY in .env.docker
   ```
   In `.env.docker.db`, replace both `change-me` passwords with letters and digits only.
2. Start the stack. Pending migrations run automatically:
   ```bash
   docker compose up -d --build --wait
   ```
3. Load the demo store (safe to repeat):
   ```bash
   docker compose exec app php artisan db:seed --force
   ```

The API is at `http://localhost:8080/api`, and the health check is at `http://localhost:8080/up`.

| Task | Command |
| --- | --- |
| Status | `docker compose ps` |
| Logs | `docker compose logs -f app web` |
| Artisan | `docker compose exec app php artisan <command>` |
| Tests | `docker compose --profile test run --rm test` |
| Stop (keeps data) | `docker compose down` |

On first start MySQL creates two databases, each with its own user: `storelab` for the app and
`storelab_test` for tests. The test runner refuses to run against the app database.
`docker compose down -v` **deletes** the database and uploaded images.

`AUTO_MIGRATE=true` suits this single-container setup. When several app containers run at once,
set it to `false` and run `php artisan migrate --force` once per release, after taking a database backup.

### Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@storelab.test` | `password` |
| Customer | `customer@storelab.test` | `password` |

### Demo data

`php artisan migrate --seed` runs `CatalogSeeder`, which loads 36 products in 8 categories from
`database/seeders/data/catalog.json` and copies their photos from `database/seeders/data/products/`
to the public disk. The seeder can be run again safely; it updates existing products instead of duplicating them.

### Product images

Admins can upload a product image (`image`: jpg, jpeg, png or webp, max 2 MB) when creating or updating a product.
The file is stored on the `public` disk and every product response includes an `image_url`.

## Frontend

The storefront and admin panel for this API live in a separate React app:
**[storelab-frontend](https://github.com/ahmedmoh14314-code/storelab-frontend)**.
Run this API first, then follow the frontend README.

## Testing

The project includes PHPUnit feature tests using a separate MySQL test database.

Configure `.env.testing` with an isolated `storelab_test` database before running:

`php artisan test`

## Project Status

StoreLab is a learning project focused on backend development, not a production-ready e-commerce platform.

The current version covers the core API without online payments. The React frontend is available in [storelab-frontend](https://github.com/ahmedmoh14314-code/storelab-frontend).
