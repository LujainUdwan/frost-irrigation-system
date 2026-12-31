# Frost and Irrigation System

A sensor-free system that helps farmers in Jordan decide when and how much to irrigate, and warns them about frost. It uses free weather, satellite and soil data.

**Status:** the backend is under development.

## Technologies

- Laravel 13 (PHP 8.3)
- MySQL 8.4
- Docker
- GitHub Actions

## Run with Docker

Requirements: Git and Docker Desktop.

```bash
git clone https://github.com/LujainUdwan/frost-irrigation-system.git
cd frost-irrigation-system
docker compose up --build
```

Open http://localhost:8000

To stop the system, press Ctrl + C, then run:

```bash
docker compose down
```

## Run the tests

Requirements: PHP 8.3 and Composer.

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

The tests also run automatically on GitHub for every pull request.

## Project structure

- `backend/`: Laravel Web API
- `.github/workflows/`: automated tests
- `docker-compose.yml`: runs the backend and the database