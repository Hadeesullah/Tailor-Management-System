# Tailor Management System — Admin Panel

A complete admin panel for managing a tailoring business, built with **plain PHP (PDO)**, **MySQL/MariaDB**, and a responsive **HTML/CSS** frontend. No frameworks required.

## Features

- **Authentication** — secure login with `password_hash`/`password_verify`, session protection, and CSRF tokens on every form.
- **Dashboard** — key stats (customers, orders, active tailors, fabrics), revenue & advances, recent orders, upcoming deliveries, and orders-by-status breakdown.
- **Customers** — full CRUD with search by name/phone/email.
- **Measurements** — per-customer measurements (chest, waist, hip, shoulder, sleeve, neck, inseam, length) with customer filtering.
- **Orders** — auto-generated order numbers, customer/tailor/fabric assignment, status workflow (pending → in progress → ready → delivered/cancelled), pricing, advances, and outstanding balance.
- **Staff / Tailors** — manage tailors, specialties, salaries, and active status.
- **Fabrics Inventory** — track stock (meters), price per meter, computed stock value, and suppliers.
- **Reports** — revenue by status, top customers, tailor workload, low-stock fabrics, and monthly order trends.

## Tech Stack

- PHP 8.x (PDO, prepared statements)
- MySQL 5.7+ / MariaDB 10+
- Vanilla HTML + CSS (no build step)

## Project Structure

```
config/         App + database configuration
database/       schema.sql (tables) and seed.sql (sample data + admin user)
includes/       db connection, auth, helpers, shared header/footer
assets/         CSS and JS
*.php           Page controllers (dashboard, customers, orders, …)
```

## Setup

### 1. Create the database and load schema + sample data

```bash
mysql -u root < database/schema.sql
mysql -u root < database/seed.sql
```

### 2. Create a database user (optional, recommended)

```sql
CREATE USER 'tailor_user'@'localhost' IDENTIFIED BY 'tailor_pass';
GRANT ALL PRIVILEGES ON tailor_db.* TO 'tailor_user'@'localhost';
FLUSH PRIVILEGES;
```

Credentials are read from `config/config.php` and can be overridden via the
`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables.

### 3. Run the app

With PHP's built-in server (development):

```bash
php -S localhost:8000
```

Or point Apache/Nginx at the project root.

### 4. Log in

Open <http://localhost:8000> and sign in with the seeded admin account:

- **Email:** `admin@tailor.test`
- **Password:** `admin123`

## Security Notes

- All queries use prepared statements (no string-concatenated SQL).
- Every state-changing form is protected with a CSRF token.
- Output is escaped with `htmlspecialchars` to prevent XSS.
- Change the default admin password after first login (or update the seed).
