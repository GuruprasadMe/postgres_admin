# PostgresAdmin - PostgreSQL Management Suite

A complete web-based PostgreSQL database management tool, built with PHP. Think of it as **phpMyAdmin, but for PostgreSQL** — simple, clean, and gets the job done.

This tool lets you manage your PostgreSQL databases right from the browser. No heavy installations, no complicated setups. Just drop it into your web server directory, and you're good to go.

---

## What It Does

- **Browse & Manage Databases** — View all your databases, create new ones, drop the ones you don't need
- **Table Operations** — Browse data with pagination & sorting, view structure, indexes, constraints, foreign keys
- **Insert / Edit / Delete** — Full CRUD operations on your table data with a clean form interface
- **SQL Editor** — Write and execute queries with syntax highlighting (CodeMirror), auto-complete, and query formatting
- **Search** — Advanced search with 14 operators (=, LIKE, ILIKE, IN, BETWEEN, IS NULL, and more)
- **Import & Export** — Import `.sql` files, export tables as SQL or CSV
- **User & Role Management** — Create, modify, and drop PostgreSQL roles and manage privileges
- **Session Timeout** — Configurable session expiry with a live countdown timer and warning before logout
- **Dark Mode** — Because why not

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.x |
| Database | PostgreSQL (target DB being managed) |
| Frontend | Bootstrap 5, Bootstrap Icons |
| SQL Editor | CodeMirror 5 (with PostgreSQL mode) |
| Fonts | Inter (UI), Cascadia Code (monospace) |

> **Note:** This application does NOT require MariaDB/MySQL. It connects directly to your PostgreSQL server using your PG credentials — no separate app database needed.

---

## Dependencies

Before you set this up, make sure you have the following ready on your machine:

### Required

- **PHP 8.0 or higher** — with these extensions enabled in `php.ini`:
  - `pdo_pgsql`
  - `pgsql`
  - `openssl`
  - `mbstring`
  - `session`
- **PostgreSQL 12+** — running and accessible
- **Apache / Nginx** — or any PHP-capable web server (Laragon, XAMPP, WAMP, etc.)

### Enabling PHP PostgreSQL Extensions

If `pdo_pgsql` and `pgsql` are not enabled, open your `php.ini` file and uncomment (remove the `;`) these lines:

```ini
extension=pdo_pgsql
extension=pgsql
```

Then restart your web server (Apache/Nginx).

---

## Installation

1. **Clone the repository:**

```bash
git clone https://github.com/GuruprasadMe/postgres_admin.git
```

2. **Place it in your web server's root directory:**

For example, if you're using Laragon, drop it into `www/`. For XAMPP, put it in `htdocs/`.

```bash
# Laragon
cp -r postgres_admin /path/to/www/phppgadmin

# XAMPP
cp -r postgres_admin /path/to/htdocs/phppgadmin
```

3. **Make sure PHP has the PostgreSQL extensions enabled** (see Dependencies above).

4. **Restart your web server.**

5. **Open your browser and go to:**

```
http://localhost/phppgadmin
```

6. **Login with your PostgreSQL credentials:**
   - **Host:** `localhost` (or your PG server address)
   - **Port:** `5432`
   - **Username:** your PostgreSQL username (e.g., `postgres`)
   - **Password:** your PostgreSQL password (leave blank if using trust auth)

That's it. You're in.

---

## Project Structure

```
phppgadmin/
├── ajax/                  # AJAX endpoints (query execution, autocomplete)
├── assets/
│   ├── css/style.css      # PHPMyAdmin-inspired theme
│   └── js/app.js          # Client-side logic (session timer, CodeMirror, etc.)
├── classes/
│   ├── Auth.php           # Authentication & session management
│   └── PgConnection.php   # PostgreSQL PDO connection wrapper
├── config/
│   └── app.php            # Application settings (timeout, display, security)
├── includes/
│   ├── header.php         # Navbar, sidebar, breadcrumbs
│   ├── footer.php         # JS includes, modals
│   ├── functions.php      # Utility functions (pagination, formatting, etc.)
│   └── middleware.php      # Auth guard, CSRF, security headers
├── pages/
│   ├── login.php          # Login page
│   ├── dashboard.php      # Server overview
│   ├── databases.php      # Database listing & management
│   ├── tables.php         # Table/view/sequence/function listing
│   ├── table_browse.php   # Browse table data
│   ├── table_structure.php # Column, index, constraint management
│   ├── table_insert.php   # Insert / edit rows
│   ├── table_search.php   # Advanced search
│   ├── sql.php            # SQL query editor
│   ├── export.php         # Export (SQL / CSV)
│   ├── import.php         # Import SQL files
│   ├── users.php          # PostgreSQL role management
│   └── settings.php       # Session preferences
├── index.php              # Entry point
└── logout.php             # Session destroy
```

---

## Security

- **No credentials stored on disk** — PG credentials live only in the PHP session during your login
- **CSRF Protection** — Every form submission is validated with a per-session token
- **Security Headers** — X-Frame-Options, X-Content-Type-Options, CSP, Referrer-Policy
- **XSS Prevention** — All output is escaped with `htmlspecialchars()`
- **SQL Injection Prevention** — PDO prepared statements used everywhere
- **Session Security** — HttpOnly + SameSite=Strict cookies, session ID regeneration on login

---

## Configuration

All configurable settings are in `config/app.php`:

| Setting | Default | What It Does |
|---------|---------|-------------|
| `SESSION_TIMEOUT` | `1800` (30 min) | How long before an idle session expires |
| `ROWS_PER_PAGE` | `25` | Default rows shown in table browse |
| `MAX_TEXT_LENGTH` | `200` | Truncation length for text columns in browse view |
| `DEBUG_MODE` | `false` | Set `true` to show PHP errors (dev only) |
| `ENABLE_SECURITY_HEADERS` | `true` | Send security headers with every response |

---

## Disclaimer

This tool is built for **local development and internal use**. If you plan to expose it on a public network, please make sure you're behind HTTPS and have proper firewall rules in place. Use at your own risk on production environments.

---

## License

Open source. Use it, modify it, make it your own.
