# phplink

A lightweight, self-hosted URL shortener and click analytics platform written in plain PHP 8 with zero framework or Composer dependencies. Supports local SQLite out of the box and MySQL (PDO) for shared hosting environments such as InfinityFree.

## Live Demo

- **URL:** [https://phplink.nicemensclub.com/](https://phplink.nicemensclub.com/)

## Features

- **Zero-Dependency PHP 8 Architecture:** Plain PHP 8.x with a front controller (`index.php`) and Apache `.htaccess` clean routing—no build step, Node.js, or Composer required.
- **Dual Database Support (SQLite & MySQL):** Uses PDO with prepared statements. Defaults to local SQLite (`phplink.db`) in WAL mode for instant local testing, and switches to MySQL via `config.php` for shared hosting.
- **Security Controls:**
  - `PASSWORD_BCRYPT` (`cost = 12`) password hashing (`password_hash` / `password_verify`).
  - Session-based CSRF token validation (`hash_equals`) on all `POST` actions.
  - `HttpOnly` + `SameSite=Lax` sessions with `session_regenerate_id(true)` on login.
  - Strict `http://` / `https://` URL validation, ownership checks on deletion, and `.htaccess` rules blocking direct web access to `config.php`, `src/`, `views/`, and database files.
- **Redirect & User-Agent Analytics:** Logs clicks inside a database transaction with OS, browser, device category, referrer, client IP (with optional SHA-256 hashing), and optional proxy geo headers. Uses `302 Found` with `Cache-Control: no-store` so browser caching does not skip analytics, and ignores prefetch requests.
- **Minimal Dark UI & Geographic Map:** High-contrast responsive interface with summary KPIs, link management, copy-to-clipboard, delete confirmation modal, Highcharts choropleth world map (`assets/world.topo.json`), and live connection logs.

## Directory Structure

```text
.
├── .htaccess           # Clean URL routing & sensitive file protection
├── index.php           # Front controller & route dispatcher
├── config.example.php  # Configuration template (SQLite / MySQL)
├── schema.mysql.sql    # Optional manual MySQL import for phpMyAdmin
├── assets/
│   ├── styles.css      # Design tokens & responsive styles
│   └── world.topo.json # Bundled world TopoJSON map dataset
├── src/
│   ├── helpers.php     # Escaping, UUID v4, URL & view rendering helpers
│   ├── db.php          # PDO connection factory & idempotent schema bootstrap
│   ├── auth.php        # Session management, CSRF, registration & login
│   ├── ua.php          # User-Agent parser & request analytics extractor
│   └── links.php       # Short code generator, CRUD & click transactions
└── views/
    ├── layout.php      # Shared HTML shell & navigation header
    ├── home.php        # Public URL shortening form
    ├── login.php       # Sign-in page
    ├── register.php    # Registration page
    ├── dashboard.php   # Authenticated analytics & link console
    └── error.php       # 403 / 404 / 500 error view
```

## Prerequisites

- PHP 8.0+ with `pdo`, `pdo_sqlite` (local) or `pdo_mysql` (MySQL/InfinityFree), `mbstring`, and `openssl` extensions.

## Local Quick Start (SQLite)

No configuration file is required for local development—`phplink` falls back to `config.example.php` and automatically creates `phplink.db`:

```bash
git clone https://github.com/alliancellm/phplink.git
cd phplink
php -S 127.0.0.1:8080 index.php
```

Open `http://127.0.0.1:8080` in your browser.

## Deploying to InfinityFree (MySQL)

1. Create a hosting account and domain/subdomain in the InfinityFree panel.
2. Open **MySQL Databases** and create a database; note the **Hostname**, **Database Name**, **Username**, and **Password**.
3. Copy `config.example.php` to `config.php`, set `'driver' => 'mysql'`, and fill in your MySQL credentials.
4. Upload all project files—including the hidden `.htaccess` file (excluding `.git` and local `*.db` files)—into `htdocs/` via FTP (FileZilla) or the online File Manager.
5. Visit your domain. Tables are created automatically on first request, or you can import `schema.mysql.sql` directly via phpMyAdmin.

## License

This project is licensed under the GNU General Public License v3.0 (GPL-3.0). See [LICENSE](LICENSE) for details.
