# Synergy Food

A hostable PHP CRUD food website. The public page displays available menu items; `admin.php` lets you add, edit, hide, and delete items.

## Requirements

- PHP 8.1 or newer
- PDO **MySQL** (`pdo_mysql`) — default driver; works with XAMPP/phpMyAdmin and cloud hosts
- or PDO **SQLite** (`pdo_sqlite`) — zero-config fallback via `DB_DRIVER=sqlite`

## Run locally

From this folder, run:

```powershell
php -S localhost:8000
```

Then open <http://localhost:8000> in a browser. The SQLite database is created and seeded automatically at `data/synergy.sqlite`.

## Hosting on Render

The repo ships with a `Dockerfile` (PHP 8.2 Apache, `pdo_mysql` + `pdo_sqlite`) and a Blueprint (`render.yaml`). Every database setting is environment-configurable — see the defines at the top of `config.php`: `DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSL`, `DB_SQLITE_PATH`. Tables are created and seeded automatically on first request against any empty database.

> **Note:** Render's managed databases are PostgreSQL and Redis only — there is no managed MySQL on Render.

### Option A — quick demo (zero setup, ephemeral data)

1. Push this folder to GitHub.
2. On Render: **New + > Blueprint**, pick the repo (or add a Docker Web Service manually).
3. Set one environment variable: `DB_DRIVER=sqlite`.
4. Deploy. Done — but free instances have an **ephemeral disk**: bookings and menu edits reset on every restart/redeploy. Fine for demos, not for real reservations.

### Option B — persistent MySQL (recommended)

Use a free external MySQL-compatible provider such as [TiDB Cloud Serverless](https://www.pingcap.com/tidb-serverless/) or Aiven's free MySQL plan:

1. Create a cluster/database at the provider; note the host, port, user, password and database name.
2. In Render (**your service > Environment**), set:
   - `DB_DRIVER=mysql`
   - `DB_HOST`, `DB_PORT` (`4000` for TiDB Cloud, `3306` for most others), `DB_NAME`, `DB_USER`, `DB_PASS`
   - `DB_SSL=1` — TiDB Cloud and Aiven require TLS
3. Save; Render redeploys and the app builds its tables on first visit.

Data now survives deploys and restarts. Locally nothing changes: with no env vars set, XAMPP keeps using the `dbmspsa` MySQL database via phpMyAdmin.

### Traditional PHP hosting

Upload the project to any PHP 8.1+ host with `pdo_mysql`, point `DB_*` settings at your MySQL server (or import `schema.sql` manually), make `data/` writable if you ever switch to `DB_DRIVER=sqlite` (`data/.htaccess` blocks direct downloads of the file), and keep error display off in production.

Before publishing anything public: change the admin password and enable HTTPS.

## CRUD routes

- `index.php`: public menu and category filtering
- `admin.php`: create, read, update, and delete menu items
- `schema.sql`: database schema reference
