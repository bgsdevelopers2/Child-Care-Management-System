# Child Care Management System (CDCMS)

A full-stack PHP 8.2 web application for managing child day care programs, babysitter profiles, parent enrollments, and staff/admin operations — backed by **Cloudflare D1 (SQLite)** and ready for containerized deployment on **Render (Docker)**.

## Features

### Public Portal
- **Home & About Us**: Dynamic welcome and center information managed from the Admin Settings panel.
- **Services / Programs** (`/?page=programs`): Searchable accordion listing of active child care programs stored in Cloudflare D1.
- **Babysitters Directory** (`/?page=babysitters`): Live search and modal detail view (`view_babysitter.php`) for active babysitters.
- **Online Enrollment & Status Tracker** (`/?page=enrollment`):
  - Parents/guardians can submit child & guardian details and receive a unique Enrollment Code (`XXX-YYYYMM0001`).
  - Parents can look up their live enrollment status (`Pending` / `Confirmed`) by code.

### Admin & Staff Panel (`/admin`)
- **Role-Based Access Control**:
  - **Staff (`type = 2`)**: Access to Dashboard, Enrollment List (view, print, confirm/pending status, delete), Babysitter List (create, edit, upload photo, view, delete), and My Account.
  - **Administrator (`type = 1`)**: Full access including Services/Programs CRUD, User Management (create, edit, verify, delete), and System Settings (name, contact info, welcome/about content, logo, cover image).
- **Security Hardening**:
  - `password_hash()` / `password_verify()` (bcrypt) authentication with session regeneration on login.
  - Parameterized `?` SQLite queries and atomic `batch()` writes via Cloudflare D1 REST API (`includes/D1Client.php`).
  - Server-side session + role enforcement on all admin pages and AJAX endpoints.
  - Strict `?page=` route allowlisting (no LFI), HTML escaping (`htmlspecialchars`), image upload MIME/dimensions validation, and proxy-aware secure session cookies (`HttpOnly`, `SameSite=Lax`, `Secure`).
  - `.htaccess` protection blocking HTTP access to `.env`, `schema.sql`, `includes/`, and configuration files.

## Default Seed Accounts

| Role | Username | Password |
| :--- | :--- | :--- |
| Administrator | `admin` | `admin123` |
| Staff | `cblake` | `cblake123` |

> Change default passwords immediately after deploying to production.

## Environment Variables

Copy `.env.example` to `.env` for local development (never commit `.env`):

```env
CF_ACCOUNT_ID=your_cloudflare_account_id
CF_API_TOKEN=your_cloudflare_d1_api_token
CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
APP_TIMEZONE=UTC
```

`includes/env.php` supports both `CF_*` and `CLOUDFLARE_*` prefixes and never overwrites environment variables injected by Render.

## Database Setup (Cloudflare D1)

Apply `schema.sql` to your Cloudflare D1 database using Wrangler or the D1 REST API:

```bash
npx wrangler d1 execute <your-d1-database-name> --remote --file=schema.sql
```

## Local Development

```bash
cp .env.example .env
# Fill in your Cloudflare D1 credentials in .env
php -S 127.0.0.1:8000
```

Visit `http://127.0.0.1:8000/` and check `http://127.0.0.1:8000/health.php`.

## Deploying on Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. In Render, click **New +** → **Web Service** (or **Blueprint** using `render.yaml`).
3. Connect the GitHub repository and ensure **Runtime** is set to **Docker**.
4. Set **Health Check Path** to `/health.php`.
5. Under **Environment**, add your `CF_ACCOUNT_ID`, `CF_API_TOKEN`, `CF_D1_DATABASE_ID`, and `APP_TIMEZONE=UTC`.
6. Deploy and verify `/health.php` returns `{"status":"ok","database":"connected"}`.
