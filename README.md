# Vermex Pest Solutions

A web-based management system for a pest-control business, migrated from a legacy
plain-PHP application to **Laravel 12**. It covers clients and contracts, dispatch
(job orders), site inspections, payments and billing, inventory with stock audit,
dashboards, and reports.

The legacy source lives in `vermex-website/` for reference only; it is no longer
the application that runs in production.

---

## Table of contents

1. [Stack](#stack)
2. [Feature overview](#feature-overview)
3. [User manual](#user-manual)
4. [Installation guide (local development)](#installation-guide-local-development)
5. [Importing legacy data](#importing-legacy-data)
6. [Running tests](#running-tests)
7. [Deployment](#deployment)
8. [Useful Artisan commands](#useful-artisan-commands)
9. [Troubleshooting](#troubleshooting)
10. [Project structure](#project-structure)
11. [Documentation](#documentation)

---

## Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Database | MySQL 8 / MariaDB (production may use TiDB Cloud) |
| Frontend | Blade, Tailwind CSS 4, Alpine.js, Lucide icons |
| PDF | Client-side `html2canvas-pro` + `jsPDF` (vendored, with print fallback) |
| Auth | Laravel session auth with role-based access control |
| Tests | PHPUnit |

Assistant credentials and role checks are enforced with Laravel policies, gates,
and route middleware. Passwords are hashed with **bcrypt**.

---

## Feature overview

### Roles

| Role | Scope |
|---|---|
| **Admin** | Full access: clients, contracts, dispatch, inspections, payments, inventory, reports, and users |
| **Billing Officer** | Payments, financial reports, and read-only client accounts |
| **Field Technician** | Own job orders and inspections only |
| **Chemical Custodian** | Inventory viewing and stock adjustments only |

### Highlights

- **Clients & contracts** — searchable tabs for active clients, contracts, and
  archived clients. Clients with an outstanding balance cannot be archived.
- **Automatic contract status** — status is derived from start/end dates:
  future = *To be contracted*, within term = *Active*, past end = *Expired*.
  `Archived` and `Cancelled` are preserved; `Expiring soon` is kept until the
  contract actually expires. Contract editing is available from the Contracts tab
  and the client detail page.
- **Dispatch** — schedule job orders, assign technicians, track route status,
  capture time in/out, log materials (with automatic stock deduction), record
  area findings with action taken, and download a printable job order PDF.
- **Inspections** — admin and field inspection forms with inventory-backed
  devices, site conditions, findings, and PDF output. Installed devices come
  from inventory items in the **Device/Trap** category and saving deducts stock.
  The contract dropdown is filtered to the selected client's contracts.
- **Payments** — record collections against contracts; balances are computed from
  payments. Overpayments and payments to archived contracts are rejected. The
  ledger can be downloaded as Excel using the active filters.
- **Inventory** — item master, opening stock, exact-count and quantity
  adjustments, and an audit trail of every stock movement.
- **Reports** — financial and operational metrics with period filters and a
  one-click PDF download.
- **Users** — create accounts, change roles, disable accounts, and reset
  passwords. Admins cannot disable themselves or remove the last active admin.
- **UI** — responsive sidebar, class-based dark mode with persisted preference,
  keyboard-accessible forms, and print styles that force light mode.

---

## User manual

### 1. Signing in

1. Open the application URL (for example `http://127.0.0.1:8000` or the deployed
   Render URL).
2. Enter your **username or email** and password.
3. After login, you are redirected to the dashboard for your role:
   - Admin → `/admin/dashboard`
   - Billing Officer → `/billing/dashboard`
   - Field Technician → `/field/dashboard`
   - Chemical Custodian → `/custodian/dashboard`

Disabled accounts are signed out and cannot log in. Use the **Logout** button at
the bottom of the sidebar when finished. The logout action is POST-only.

> **Default seeded administrator:** `admin` / `Admin***`
> Change this password immediately after installation.

### 2. Common interface

- **Sidebar** — shows only the sections allowed for your role. On mobile, open it
  with the menu button.
- **Theme toggle** — the moon/sun button in the header switches light/dark mode.
  The choice is saved in the browser and restored on the next visit. Print/PDF
  output always uses the light theme.
- **Search and filters** — most lists support text search plus status/type/date
  filters.
- **Pagination** — long lists are paginated at the bottom.

### 3. Admin manual

#### Dashboard

The admin dashboard summarises active clients, active/expiring contracts,
today's and pending jobs, pending inspections, collections this month, low-stock
items, and active users. It also lists upcoming job orders.

#### Clients & Contracts

Open **Clients & Contracts** from the sidebar. There are three tabs:

1. **Active Clients** — search and filter clients by type and status. Actions:
   - **Add Client** — create a residential or commercial client.
   - **View** — open the client detail page with contracts and recent payments.
   - **Edit** — update client details.
   - **Archive** — blocked while the client has an outstanding balance. Clients
     without a balance are archived (not deleted) and can be restored.
2. **Contracts** — all contracts with client, term, status, value, and balance.
   - Filter by status or search by contract/client name.
   - **Edit** — change contract name, dates, or value. The status is recalculated
     automatically from the dates.
   - **Archive / Restore** — archived contracts are read-only for payments.
3. **Archived Clients** — restore archived clients.

To create a new contract, open a client's detail page and use **+ Add contract**.
Enter the name, dates, and value; the status is set automatically.

#### Contract status rules

| Condition | Status |
|---|---|
| Start date in the future | To be contracted |
| Today is within the start/end term | Active |
| End date has passed | Expired |
| Manually marked | Cancelled or Archived (never overwritten) |
| Previously marked expiring soon, not yet expired | Expiring soon |

Statuses are refreshed when contracts, dashboards, client details, or reports are
viewed, and by a scheduled daily command. A manual status selector is no longer
shown.

#### Dispatch (job orders)

- **Create job order** — choose the client, contract, technician, service type,
  schedule, window, and priority. The client's contract list is filtered to that
  client.
- Each job records a snapshot of the client name and service address.
- On the field job page, technicians can update status, log materials, and record
  area findings.
- Use **Download PDF** on the job page (or the admin edit page) for a printable
  job order with visit details, materials, and area findings.

#### Inspections

- **Create inspection** — choose the client, contract (only that client's
  contracts are offered), technician, status, and visit details.
- Installed devices are selected from inventory items in the **Device/Trap**
  category. Enter a quantity and optional remarks; saving deducts the quantity
  from stock and records an **Inspection Deduction** movement. Editing the
  quantities reconciles stock (removing devices restocks them).
- Record site conditions and findings/actions.
- Open an inspection to view it or download a PDF.
- Admin can edit any inspection.

#### Payments

- View the payment ledger with computed balances.
- **Record payment** — choose the contract, amount, type, method, reference, and
  date. Overpayment and payments against archived contracts are rejected.
- Filter by search, date range, payment method, and type.
- Use **Excel** to download every payment matching the active filters.

#### Inventory

- Create items with category, stock, unit, minimum threshold, cost, batch, and
  storage location.
- **Adjust stock** by adding/reducing a quantity or setting an exact count.
- Every movement is written to the inventory audit log.
- Stock cannot be reduced below zero.

#### Reports

- **Financial** — revenue, transactions, contract portfolio, outstanding balance,
  active contracts, payment-method breakdown, and contract status breakdown.
- **Operations** — job, inspection, service-type, and technician metrics.
- Use the period filter (this month, last month, year to date, custom) and
  download the report as PDF.

#### Users

- Create users with a role and status. Passwords are bcrypt-hashed.
- Edit profile details and roles.
- Enable/disable accounts; disabled users lose access on their next request.
- Reset a password from the user directory.
- Safety rules: you cannot disable your own account, and the last active admin
  cannot be demoted.

### 4. Billing Officer manual

- **Payments** — view the ledger and record payments. Balances update
  immediately. Use **Excel** to download the filtered ledger.
- **Client Accounts** — read-only tabs for clients, contracts, and archived
  clients, with a read-only client detail page. There are no add/edit/archive
  buttons.
- **Financial Reports** — financial metrics and one-click PDF download.
  Operations metrics are not available to this role.

### 5. Field Technician manual

- **Dashboard** — today's jobs, open jobs, completed-this-month count, and delayed
  jobs.
- **Job Orders** — only jobs assigned to you are listed.
  - Open a job to see visit details, materials used, and area findings, then use
    **Download PDF** for a printable job order.
  - **Update status** — Scheduled, En route, On site, Completed, or Delayed.
    Time in is stamped when the job starts; time out when it is completed.
  - **Log material usage** — available after the job leaves Scheduled. Stock is
    deducted immediately; insufficient stock is rejected.
  - **Area findings** — add rows with the area treated and the action taken, then
    save. Findings can be recorded at any status, including Completed.
- **Inspections** — only your own inspections are listed. Open one to update
  conditions, devices, findings, and completion details. Device quantities are
  drawn from Device/Trap inventory and deduct stock when saved.

### 6. Chemical Custodian manual

- **Dashboard** — inventory overview.
- **Inventory** — view items and adjust stock quantities. Creating items and other
  operational modules are not available to this role.

---

## Installation guide (local development)

### Requirements

- **PHP 8.2+** with the extensions: `pdo_mysql`, `mbstring`, `openssl`,
  `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`
- **Composer 2**
- **MySQL 8+** or **MariaDB** (XAMPP is fine on Windows)
- **Node.js 20+** and npm — only needed to rebuild CSS
- Git (optional, for cloning)

Verify PHP:

```bash
php -v
php -m
```

### 1. Get the code and install PHP dependencies

```bash
git clone <repository-url> vermex-migration-to-laravel
cd vermex-migration-to-laravel
composer install
```

If you downloaded a ZIP instead, open a terminal in the project folder and run
`composer install`.

### 2. Create the databases

Start MySQL first (for XAMPP, start **MySQL** from the XAMPP Control Panel).

```sql
CREATE DATABASE vermex_laravel
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE DATABASE vermex_laravel_test
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

The second database is used by the automated test suite.

### 3. Configure the environment

```powershell
copy .env.example .env
php artisan key:generate
```

Edit `.env` for your database:

```dotenv
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vermex_laravel
DB_USERNAME=root
DB_PASSWORD=
```

With a default XAMPP install, `root` with an empty password is usual.

Optional settings:

```dotenv
SESSION_DRIVER=file
CACHE_STORE=database
QUEUE_CONNECTION=database
```

### 4. Create the schema and seed the admin account

```bash
php artisan migrate --seed
```

This runs all migrations and creates the default admin:

- Username: `admin`
- Password: `Admin123!`

Change that password after logging in.

### 5. Build the front-end assets

The compiled CSS and vendored JavaScript are already included in `public/`.
Rebuild them if you change styles or pull new front-end changes:

```bash
npm ci
npm run css:build
```

For live style work:

```bash
npm run css:watch
```

### 6. Start the application

```bash
php artisan serve
```

Open `http://127.0.0.1:8000` and sign in with the seeded administrator.

For LAN/mobile testing on the same network:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### 7. Optional: run the scheduler

Contract statuses are refreshed when relevant pages are opened, so the scheduler
is optional. To run the daily `contracts:sync-statuses` task locally:

```bash
php artisan schedule:work
```

On a production server, add a cron entry:

```cron
* * * * * cd /path/to/vermex && php artisan schedule:run >> /dev/null 2>&1
```

### 8. Folder permissions (Linux/macOS servers)

The web-server user must be able to write to:

```text
storage/
bootstrap/cache/
```

Example for Apache on Debian/Ubuntu:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

On Windows, the project folder is normally writable by the current user and needs
no extra step.

---

## Importing legacy data

The importer copies data from the read-only legacy database
(`vermex_pest_solutions`) into the new database (`vermex_laravel`). Use it only
when migrating an existing installation.

1. Configure the legacy connection in `.env`:

   ```dotenv
   LEGACY_DB_HOST=127.0.0.1
   LEGACY_DB_PORT=3306
   LEGACY_DB_DATABASE=vermex_pest_solutions
   LEGACY_DB_USERNAME=vermex_ro
   LEGACY_DB_PASSWORD=...
   ```

   Use a **SELECT-only** database user. The target and legacy databases must not
   be the same.

2. Create the schema:

   ```bash
   php artisan migrate
   ```

3. Run a dry run first:

   ```bash
   php artisan vermex:import-legacy
   ```

4. When the report looks correct, write the records:

   ```bash
   php artisan vermex:import-legacy --execute
   ```

   Re-running is idempotent. If the target already contains data, the command
   asks for confirmation; `--force` skips that prompt and should be used only for
   an intentional refresh.

Imported users keep their legacy bcrypt hashes, so existing credentials continue
to work. Keep a backup of the legacy database (`vermex_legacy_backup_*.sql`) and
never point the importer at a writable legacy account.

---

## Running tests

The suite uses the isolated `vermex_laravel_test` database configured in
`phpunit.xml`. Make sure MySQL is running and that database exists.

```bash
php artisan test
```

Run a single suite or test:

```bash
php artisan test tests/Feature/ClientManagementTest.php
php artisan test --filter=test_admin_can_create_client
```

Coverage includes authentication, role access, clients/contracts, billing
accounts, inventory, dispatch, inspections, payments, reports, print/PDF hooks,
themes, and user management.

---

## Deployment

The recommended academic/demo deployment is **Render (Docker)** with **TiDB Cloud**.

- Full walkthrough: [`docs/deployment-render.md`](docs/deployment-render.md)
- Blueprint: `render.yaml`
- Container: `Dockerfile` + `docker/entrypoint.sh`

Quick checklist:

1. Create a TiDB Cloud Serverless database named `vermex_laravel`.
2. Import the legacy data locally into TiDB (see the deployment guide).
3. Push the repository to GitHub.
4. Create a Render Blueprint from the repository.
5. Fill in `APP_KEY`, `APP_URL`, and the TiDB `DB_*` values.
6. Keep `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`.
7. Set `SESSION_SECURE_COOKIE=true` and `TRUSTED_PROXIES=*`.

Important deployment settings:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<service>.onrender.com

DB_CONNECTION=mysql
DB_HOST=<tidb-host>
DB_PORT=4000
DB_DATABASE=vermex_laravel
DB_USERNAME=<tidb-user>
DB_PASSWORD=<tidb-password>
MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt

SESSION_DRIVER=cookie
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
LOG_LEVEL=error
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=*
```

Notes:

- Render's free web service sleeps after inactivity; open the URL a minute before
  a demo to wake it.
- Do not use a Render Secret File for the TiDB CA — Docker secret files are
  mounted root-readable while Apache runs as `www-data`. The system CA bundle is
  used instead.
- Keep the local setup (`php artisan serve` + local MySQL) ready as a fallback.

---

## Useful Artisan commands

| Command | Purpose |
|---|---|
| `php artisan serve` | Start the local development server |
| `php artisan migrate` | Run pending migrations |
| `php artisan migrate --seed` | Migrate and create the seeded admin |
| `php artisan db:seed` | Run seeders again |
| `php artisan vermex:import-legacy` | Dry-run the legacy import |
| `php artisan vermex:import-legacy --execute` | Write legacy data |
| `php artisan contracts:sync-statuses` | Recalculate contract statuses now |
| `php artisan schedule:work` | Run the scheduler in the foreground |
| `php artisan test` | Run the automated test suite |
| `php artisan optimize:clear` | Clear config, route, view, and event caches |
| `php artisan config:cache` | Cache configuration for production |
| `php artisan route:cache` | Cache routes for production |
| `php artisan view:cache` | Precompile Blade views |
| `npm run css:build` | Build minified Tailwind CSS |
| `npm run css:watch` | Rebuild Tailwind CSS on change |

Run `php artisan optimize:clear` after changing `.env` or deploying.

---

## Troubleshooting

| Symptom | Cause / fix |
|---|---|
| `No connection could be made` / `Connection refused` | MySQL is not running. Start MySQL (XAMPP Control Panel) and check `DB_HOST`/`DB_PORT`. |
| `Unknown database 'vermex_laravel'` | Create the database (see step 2) or correct `DB_DATABASE`. |
| `Access denied for user` | Wrong `DB_USERNAME`/`DB_PASSWORD`, or the database user lacks privileges. |
| 500 error with no details | Set `APP_DEBUG=true` locally and check `storage/logs/laravel.log`. |
| Login loops or `419 Page Expired` | `APP_KEY` is missing, or `storage/` / `bootstrap/cache/` is not writable. Run `php artisan key:generate` and fix permissions. |
| Page loads without styling | Rebuild assets: `npm ci && npm run css:build`, then hard-refresh the browser. |
| Tests fail with database errors | Start MySQL and create `vermex_laravel_test`; `phpunit.xml` points there. |
| Contract statuses look stale | Open the Contracts tab or run `php artisan contracts:sync-statuses`. |
| CSS build fails on a locked-down Windows machine | Use `npm run css:build`; the compiled CSS is already committed, so a rebuild is optional unless styles changed. |
| Render returns 500 after deploy | Check Render logs; usually a missing env var, wrong DB credentials, or TLS CA path. See `docs/deployment-render.md`. |

---

## Project structure

```text
app/
  Console/Commands/        Import, status sync
  Enums/                   Roles, statuses, categories
  Http/Controllers/        Admin, Billing, Field, Custodian
  Http/Requests/           Form validation
  Models/                  Eloquent models
  Policies/                Role/ownership rules
  Services/                Business logic (accounts, inspection, inventory, reports, contract status)
config/                    Application and navigation config
database/
  migrations/              Schema
  seeders/                 Default admin
docker/                    Container entrypoint
docs/                      Migration and deployment documentation
public/                    Web root, compiled CSS, vendored JS
resources/
  css/                     Tailwind source
  js/                      JavaScript source
  views/                   Blade templates and UI components
routes/                    web.php and console.php
tests/Feature/             Feature test suite
vermex-website/            Legacy application (reference only)
```

---

## Documentation

- [`docs/migration-plan.md`](docs/migration-plan.md) — migration decisions, route
  map, schema, and cutover checklist
- [`docs/deployment-render.md`](docs/deployment-render.md) — Render + TiDB Cloud
  deployment guide
- [`docs/legacy-audit.md`](docs/legacy-audit.md) — legacy data audit
- [`DESIGN.md`](DESIGN.md) — UI/design system notes

---

## Security reminder

The seeded `admin` / `Admin123!` account is for first login only. Change the
password before sharing or deploying the system, and rotate any database
credentials that were used during setup.
