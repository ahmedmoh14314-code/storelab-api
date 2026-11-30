# StoreLab API

A small e-commerce REST API built with Laravel 13 and MySQL.

I built StoreLab as a hands-on project to practice backend development with Laravel. The idea was to keep things simple: build the core of an online store, understand how the different parts work together, and handle common problems around authentication, orders, and inventory.

## Features

- **Authentication:** Registration, login, logout, and password reset using Laravel Sanctum.
- **Products & Categories:** Browse products and manage the catalog with admin permissions.
- **Shopping Cart:** Add, update, and remove products from the cart.
- **Checkout:** Stock validation, order creation, and inventory updates using database transactions.
- **Orders:** Customers can track their orders, while admins can manage order statuses.
- **Testing:** Feature tests covering checkout, inventory, permissions, and password resets.

## Tech Stack

PHP 8.3+ · Laravel 13 · MySQL · Laravel Sanctum · PHPUnit

## Getting Started

1. Clone the repository and run `composer install`.
2. Copy `.env.example` to `.env` and configure your MySQL connection.
3. Generate the application key using `php artisan key:generate`.
4. Run `php artisan migrate`.
5. Start the server with `php artisan serve`.

The API runs locally at `http://127.0.0.1:8000/api`.

Protected endpoints require a Bearer token.

## Testing

The project includes PHPUnit feature tests using a separate MySQL test database.

Configure `.env.testing` with an isolated `storelab_test` database before running:

`php artisan test`

## Project Status

StoreLab is a learning project focused on backend development, not a production-ready e-commerce platform.

The current version covers the core API without online payments or a frontend. A React frontend is planned as the next step.
