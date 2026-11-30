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

PHP 8.3+ · Laravel 13 · MySQL · Laravel Sanctum · PHPUnit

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
