# StoreLab API

**From Code to Production — Deploy, Test & Monitor**

[![CI](https://github.com/ahmedmoh14314-code/storelab-api/actions/workflows/ci.yml/badge.svg)](https://github.com/ahmedmoh14314-code/storelab-api/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

|                |                                             |
| -------------- | ------------------------------------------- |
| **Developer**  | Ahmed Mohamed Ahmed Abdelfattah Abouelmagd  |
| **Student ID** | 20232022064                                 |
| **University** | Nişantaşı University — Software Engineering |
| **Course**     | ESOF401 — Software Deployment & Maintenance |

## About

StoreLab API is a Laravel REST API for a small online store. It provides authentication, products and categories, a shopping cart, checkout with stock control, and order tracking.

The academic goal of this project is to take the API from code to a production-like environment by applying three practices:

- **Packaging** — the whole system runs in Docker containers.
- **CI/CD** — GitHub Actions builds, tests and packages every change.
- **Monitoring** — Prometheus collects API metrics and Grafana shows them on a dashboard.

## Tech Stack

| Area        | Tools                                           |
| ----------- | ----------------------------------------------- |
| Application | PHP 8.4, Laravel 13, Laravel Sanctum, MySQL 8.4 |
| Packaging   | Docker, Docker Compose, Nginx, PHP-FPM          |
| CI/CD       | GitHub Actions                                  |
| Monitoring  | Prometheus, Grafana, Redis (metrics storage)    |
| Logging     | Grafana Loki, Grafana Alloy                     |
| Testing     | PHPUnit                                         |

## System Architecture

<p align="center">
  <img src="docs/architecture/storelab-architecture.svg" alt="StoreLab API system architecture: application, monitoring and CI/CD layers" width="100%">
</p>

Client requests pass through Nginx to Laravel, which stores data in MySQL and request metrics in Redis; Prometheus scrapes `/metrics` every 15 seconds and Grafana visualizes the results. GitHub Actions builds, tests and packages the Docker images on every push, while the system itself runs locally with Docker Compose.

## How It Works

### Docker — Packaging

The whole system runs in Docker Compose: eight services start with one command, and a ninth runs the tests on demand.

| Service      | What it does                                                              |
| ------------ | ------------------------------------------------------------------------- |
| `web`        | Nginx. Receives all HTTP requests on port 8080 and serves product images. |
| `app`        | Laravel on PHP-FPM. Runs database migrations automatically on start.      |
| `mysql`      | Stores application data. Separate databases for the app and for tests.    |
| `redis`      | Keeps request metrics in memory, shared by all PHP workers.               |
| `prometheus` | Collects metrics from the API.                                            |
| `grafana`    | Shows the monitoring dashboard and the alert rule.                        |
| `loki`       | Stores the application logs.                                              |
| `alloy`      | Collects the container logs and sends them to Loki.                       |
| `test`       | Runs PHPUnit on demand against the isolated test database.                |

![Docker Compose services running](docs/screenshots/docker-compose-ps.png)
_All services running and healthy (`docker compose ps`)._

### Prometheus — Metrics

The API records two metrics for every `/api` request and publishes them at `/metrics`:

- `storelab_http_requests_total` — request count by method, route and status
- `storelab_http_request_duration_seconds` — response time

Prometheus reads this endpoint every 15 seconds.

![Prometheus target](docs/screenshots/prometheus-targets.png)
_Prometheus scraping the StoreLab API — target is UP._

### Grafana — Dashboard

Grafana turns the Prometheus data into a dashboard: API status, total requests, error rate, and response time (average and p95). The data source and dashboard load automatically from files, with no manual setup.

![Grafana dashboard](docs/screenshots/grafana-dashboard.png)
_The StoreLab API dashboard in Grafana._

### GitHub Actions — CI/CD

The [CI workflow](.github/workflows/ci.yml) runs on every push and pull request to `main`:

| Stage       | What happens                                               |
| ----------- | ---------------------------------------------------------- |
| **Build**   | Builds the Docker test image.                              |
| **Test**    | Starts MySQL with temporary credentials and runs PHPUnit.  |
| **Package** | Builds the final Laravel (`app`) and Nginx (`web`) images. |

The system runs locally with Docker Compose; the pipeline does not deploy to an external server.

![GitHub Actions pipeline](docs/screenshots/github-actions.png)
_A successful pipeline run: Build → Test → Package._

### Logging

Laravel writes JSON logs. Checkout events use `INFO` (order placed), `WARNING` (checkout rejected) and `ERROR` (unexpected failure). Grafana Alloy sends the container logs to Loki, and Grafana can search them and filter by level, for example `{service="app", level="ERROR"}`. They are also visible with `docker compose logs -f app`.

## Getting Started

**Requirements:** Docker Desktop and Git. PHP and MySQL are not needed on your machine.
The commands below are for Windows PowerShell.

### 1. Clone the project

```powershell
git clone https://github.com/ahmedmoh14314-code/storelab-api.git
cd storelab-api
```

### 2. Create the environment files

```powershell
Copy-Item .env.docker.example .env.docker
Copy-Item .env.docker.db.example .env.docker.db
Copy-Item .env.docker.grafana.example .env.docker.grafana
```

These files are ignored by Git, so your secrets stay on your machine.

| File                  | What to change                                                   |
| --------------------- | ---------------------------------------------------------------- |
| `.env.docker`         | `APP_KEY` (see step 3)                                           |
| `.env.docker.db`      | Replace both `change-me` passwords. Use letters and digits only. |
| `.env.docker.grafana` | Set your Grafana admin password.                                 |

### 3. Generate the Laravel key

```powershell
docker compose build app
docker compose run --rm --no-deps app php artisan key:generate --show
```

Copy the printed value (it starts with `base64:`) into `APP_KEY=` in `.env.docker`.

### 4. Start the system

```powershell
docker compose up -d --build --wait
docker compose exec app php artisan db:seed --force
```

The second command loads demo products, categories and accounts. It is safe to run again.

## Local Services

| Service      | URL                           |
| ------------ | ----------------------------- |
| API          | http://localhost:8080/api     |
| Health check | http://localhost:8080/up      |
| Metrics      | http://localhost:8080/metrics |
| Prometheus   | http://localhost:9090         |
| Grafana      | http://localhost:3000         |

Log in to Grafana with the values from `.env.docker.grafana`. The StoreLab dashboard opens as the home page.

## Running Tests

```powershell
docker compose --profile test run --rm --build test
```

Tests run against the separate `storelab_test` database. The test runner refuses to use the application database.

## Useful Commands

| Task              | Command                      |
| ----------------- | ---------------------------- |
| Container status  | `docker compose ps`          |
| Application logs  | `docker compose logs -f app` |
| Stop (keeps data) | `docker compose down`        |

> `docker compose down -v` deletes the database, uploaded images and monitoring data.

## Related

The React storefront and admin panel live in [storelab-frontend](https://github.com/ahmedmoh14314-code/storelab-frontend).
