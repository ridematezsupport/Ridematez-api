# Ridematez Backend API (Laravel 12)

Minimal, beginner-friendly REST API backend for **Ridematez** built with **PHP Laravel 12**, **Laravel Sanctum**, and **MySQL**.

Currently implemented: **Authentication API only** (`signin=true` / `signin=false` with Phone + OTP).

---

## Database Tables (Only 2 App Tables)

1. **`users_information_table`** — `id` (10-digit unique string), `first_name`, `last_name`, `phone` (unique), `email` (optional, unique), `otp` (hashed), `otp_expires_at`, `is_verified`, `phone_verified_at`, timestamps
2. **`access_tokens_table`** — Sanctum Bearer tokens for logged-in sessions

*(Laravel automatically creates a `migrations` tracking table as well.)*

---

## Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/api/v1/health` | Public | Verify the API server is running |
| POST | `/api/v1/auth/otp/send` | Public | Generate OTP (`signin=true` or `signin=false`) |
| POST | `/api/v1/auth/otp/verify` | Public | Verify OTP and get Bearer token |
| POST | `/api/v1/auth/logout` | Bearer Token | Revoke current access token |

- **`signin=true` (Sign In):** requires only `phone`. User must already exist.
- **`signin=false` (Sign Up):** requires `first_name`, `last_name`, `phone`, and optional `email`.

---

## Quick Start (Windows + XAMPP)

1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Open <http://localhost/phpmyadmin> and create a database named **`ridematez`**.
3. Run migrations:
   ```powershell
   C:\xampp\php\php.exe artisan migrate
   ```
4. Start the API server:
   ```powershell
   C:\xampp\php\php.exe artisan serve
   ```
5. API base URL: **`http://127.0.0.1:8000/api/v1`** (Android emulator: `http://10.0.2.2:8000/api/v1`).

---

## Docs

- API guide: [docs/API_GUIDE.md](docs/API_GUIDE.md)
- Postman collection: [docs/ridematez.postman_collection.json](docs/ridematez.postman_collection.json)

---

## Deploy on Render (Docker)

This repo includes a Render-ready [Dockerfile](Dockerfile) and [docker-entrypoint.sh](docker-entrypoint.sh).

1. In Render, create a **Web Service** connected to your GitHub repo and choose **Docker** as the runtime (Render auto-detects `Dockerfile`).
2. Set these **Environment Variables** in Render:
   - `APP_NAME=Ridematez`
   - `APP_ENV=local` *(temporarily while testing with `debug_otp`)*
   - `APP_DEBUG=false`
   - `APP_KEY=` *(generate with `php artisan key:generate --show`)*
   - `APP_URL=https://ridematez-api.onrender.com`
   - `CACHE_STORE=file`
   - `SESSION_DRIVER=file`
   - `OTP_DRIVER=log`
   - `OTP_EXPOSE_IN_RESPONSE=true` *(set `false` once you connect real SMS)*
   - Database variables (`DB_CONNECTION=mysql` with external MySQL host/port/db/user/password, **or** `DB_CONNECTION=pgsql` with Render PostgreSQL, **or** `DB_CONNECTION=sqlite` + `DB_DATABASE=/var/www/html/storage/database.sqlite` for temporary testing).
3. Migrations run automatically on startup. Once Render shows **Live**, test:
   `https://ridematez-api.onrender.com/api/v1/health`
