# PFApointage

Employee attendance application: QR code and GPS check-in, leave requests,
absences, dashboards and reports.

| Part | Technology | Address |
|---|---|---|
| `frontend/` | React 19, Vite, served by nginx | http://localhost:5173 |
| `backend/` | Laravel 12 API, PHP 8.3, Apache | http://localhost:8000/api |
| `db` | MySQL 8.4 | only reachable by the backend |

## First start

You need Git and Docker Desktop. Run these commands in PowerShell, from the
project folder.

1. Create the two configuration files (they are never committed):

   ```powershell
   Copy-Item .env.example .env
   Copy-Item backend\.env.example backend\.env
   ```

   Open `.env` and choose your own passwords, with letters and numbers only.

2. Build the images and create the application key:

   ```powershell
   docker compose build
   docker compose run --rm --no-deps backend php artisan key:generate --show
   ```

   Copy the `base64:...` value to the `APP_KEY=` line of `backend/.env`.

3. Start the application and prepare the database:

   ```powershell
   docker compose up -d
   docker compose exec backend php artisan migrate --force
   docker compose exec backend php artisan db:seed --class=AdminSeeder --force
   ```

Open http://localhost:5173 (use `localhost`, not `127.0.0.1`).

| Demo account | Password |
|---|---|
| admin@pointage.com | admin123 |
| ahmed@test.com | 123456 |

These accounts are for development only.

## After each `git pull`

```powershell
docker compose up -d --build
docker compose exec backend php artisan migrate --force
```

## Tests

The tests use an in-memory database, so they never touch your data.

```powershell
docker run --rm -v "${PWD}/backend:/app" -v pointage-vendor:/app/vendor -w /app pointage-backend sh -c "composer install && php artisan test"
```
