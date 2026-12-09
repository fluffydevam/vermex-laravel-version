# Deploying Vermex to Render (Docker) + TiDB Cloud

This is the recommended host for the academic deployment: Render runs Laravel as a
normal long-lived PHP/Apache container, so no serverless workarounds are needed.
TiDB Cloud provides the MySQL-compatible database.

> **TL;DR:** import data locally → push to GitHub → Render Blueprint → fill secrets →
> warm the service before the demo.

---

## 1. Create the TiDB Cloud database

1. Create a **TiDB Cloud Serverless** cluster (region **Singapore** pairs well with
   Render's Singapore region).
2. Create a database named `vermex_laravel`.
3. Note the connection details:
   - host (e.g. `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`)
   - port **4000**
   - username / password
4. TLS is required. No CA upload is needed on Render: the Docker image already
   ships Debian's CA bundle at `/etc/ssl/certs/ca-certificates.crt`, and TiDB's
   Let's Encrypt certificate chains to it. For the local import only, download
   `isrgrootx1.pem` and point `MYSQL_ATTR_SSL_CA` at it.

Use Serverless rather than Dedicated: Render's outbound IPs are dynamic, so
Dedicated clusters with IP allowlists are awkward.

---

## 2. Import the legacy data (run locally, once)

The importer needs the legacy `vermex_pest_solutions` database, which is not
reachable from Render. Run this from your machine, pointing only the target
database at TiDB:

```powershell
$env:DB_HOST="gateway01.ap-southeast-1.prod.aws.tidbcloud.com"
$env:DB_PORT="4000"
$env:DB_DATABASE="vermex_laravel"
$env:DB_USERNAME="<tidb-user>"
$env:DB_PASSWORD="<tidb-password>"
$env:MYSQL_ATTR_SSL_CA="C:\path\to\isrgrootx1.pem"

php artisan migrate --force
php artisan vermex:import-legacy
```

`LEGACY_DB_*` keeps pointing at your local legacy database. Close that PowerShell
session afterwards; your local `.env` is unchanged.

> Shell environment variables win over `.env` values, so this does not modify your
> local development setup.

If you are starting from an empty database and do not have the legacy import,
run `php artisan migrate --force` and create users through
`php artisan db:seed --force` instead.

---

## 3. Generate an application key

```powershell
php artisan key:generate --show
```

Copy the `base64:...` output into Render's `APP_KEY` variable.

---

## 4. Deploy with the Render Blueprint

1. Push the repository (including `Dockerfile`, `docker/entrypoint.sh`,
   `render.yaml`, `.dockerignore`) to GitHub.
2. In Render: **New + → Blueprint**, select the repository.
3. Render reads `render.yaml` and creates the `vermex` web service.
4. Fill in the values marked `sync: false`:
   - `APP_KEY`
   - `APP_URL` (`https://<service-name>.onrender.com`)
   - `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
5. Deploy. The health check is `GET /up`.

> Do **not** use a Render Secret File for the TiDB CA. Render mounts Docker
> secret files root-readable, while Apache runs as `www-data`, so PDO cannot
> read them. The system CA bundle avoids that failure mode.

The first request after a deploy compiles Blade views, so it is slower than
subsequent requests.

---

## 5. Environment variables

| Variable | Value | Notes |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | Never enable in the demo |
| `APP_KEY` | `base64:...` | From step 3 |
| `APP_URL` | `https://...onrender.com` | |
| `DB_CONNECTION` | `mysql` | TiDB speaks MySQL |
| `DB_HOST` / `DB_PORT` | TiDB host / `4000` | |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | TiDB credentials | |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` | Debian system CA bundle |
| `SESSION_DRIVER` | `cookie` | No `sessions` table migration exists; cookie survives restarts |
| `CACHE_STORE` | `database` | `cache` tables exist |
| `QUEUE_CONNECTION` | `sync` | No worker is run |
| `LOG_CHANNEL` | `stderr` | Render captures stdout/stderr |
| `LOG_LEVEL` | `error` | Keep logs small |
| `SESSION_SECURE_COOKIE` | `true` | HTTPS only |
| `TRUSTED_PROXIES` | `*` | Render terminates TLS at its proxy |

`bootstrap/app.php` now trusts forwarded headers based on `TRUSTED_PROXIES`, so
`asset()` and secure cookies use `https` behind Render's proxy.

---

## 6. Troubleshooting

| Symptom | Check |
|---|---|
| 500 after deploy | Render logs (`stderr`); usually a missing env var or unwritable `storage/` |
| CSS/JS missing | Apache document root is `/var/www/html/public`; `.htaccess` override enabled |
| `SQLSTATE[HY000] [3159]` / TLS errors | `MYSQL_ATTR_SSL_CA` must be `/etc/ssl/certs/ca-certificates.crt` |
| `[1105] Access denied` on Render | TiDB firewall rule; Render egress IPs are dynamic, so allow `0.0.0.0/0` |
| `Connection refused` | TiDB host/port `4000`, cluster is running |
| Random logouts | `SESSION_SECURE_COOKIE`/`TRUSTED_PROXIES`; cookie sessions need HTTPS |
| Contract delete leaves payments | TiDB may not enforce foreign-key cascades; avoid demoing contract deletion or delete payments explicitly |

---

## 7. Free-tier notes for the demo

- The free web service **spins down after 15 minutes of inactivity** and takes
  roughly 30–60 seconds to wake. Open the URL a minute before presenting.
- 512 MB RAM is sufficient for this app.
- No persistent disk is needed: there are no uploads, sessions are cookies,
  cache is in TiDB, and compiled views are ephemeral.

### Local fallback

Keep the local setup (`php artisan serve` + local MySQL) ready. If Render or
TiDB is slow/unavailable during the presentation, demonstrate locally.
