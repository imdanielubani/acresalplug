# Deploying ACReSAL EIA Portal to a VPS with Dokploy

This guide covers deploying this Laravel application to a VPS that uses **Dokploy** as its hosting panel. Dokploy builds the app as a Docker container, puts it behind Traefik (a reverse proxy with automatic HTTPS) and runs the database next to it.

---

## 0. What this app needs (from the codebase)

| Concern | What the code does | What production needs |
|---|---|---|
| Runtime | Laravel 13, `php ^8.3` | PHP 8.4 container (FPM + Nginx) |
| Frontend | Vite 8 + Tailwind 4 + GSAP (`resources/css/app.css`, `resources/js/app.js`) | `npm run build` at build time (Node 22) |
| Database | `.env.example` uses SQLite; sessions, cache and queue all use the `database` driver | **MySQL 8** service in Dokploy |
| Uploads | Stamps, signatures, PDFs, receipts, certificates are stored on the `local` disk → `storage/app/private/applications/{id}/...` (max 10 MB each, several per form) | **Persistent volume** on `storage/app` + PHP upload limits raised |
| File access | Served through `ApplicationFileController` (auth-checked); no `storage:link` needed | — |
| Notifications | `database` + `mail` channels, sent **synchronously** (no `ShouldQueue`) | Working SMTP credentials, or the request that triggers mail will fail |
| Queue / scheduler | No queued jobs, no scheduled tasks | No worker or cron container needed (yet) |
| Health check | `/up` route is registered | Use it for the Dokploy health check |
| Seed data | `DatabaseSeeder` → super admin, document types, states, LGAs, categories | Run once after the first deploy |

> ⚠️ **Security:** `SuperAdminSeeder` creates `superadmin@example.com` with password `password`. Change that password as soon as you have seeded (step 9), or edit the seeder before deploying.

---

## 1. Prepare the VPS and install Dokploy

**Minimum VPS:** 2 vCPU, 2 GB RAM (4 GB recommended), 30 GB+ disk, Ubuntu 22.04/24.04 or Debian 12.

```bash
# SSH in as root (or a sudo user)
ssh root@YOUR_SERVER_IP

# Update the OS
apt update && apt upgrade -y

# Install Dokploy (installs Docker, Swarm, Traefik and the Dokploy panel)
curl -sSL https://dokploy.com/install.sh | sh
```

Open these ports in the VPS provider's firewall or security group:

| Port | Purpose |
|---|---|
| 22 | SSH |
| 80 | HTTP (Let's Encrypt challenge + redirect) |
| 443 | HTTPS |
| 3000 | Dokploy dashboard (you can close it once the panel has its own domain) |

Then open `http://YOUR_SERVER_IP:3000` and create the admin account.

**Optional but recommended:** in Dokploy, go to **Settings → Server → Domain** and give the panel its own domain (for example `panel.yourdomain.com`) with HTTPS, then close port 3000.

---

## 2. Point your domain at the server

At your DNS provider, create:

```
Type  Name                Value
A     eia (or @)          YOUR_SERVER_IP
```

For example, `eia.yourdomain.com → YOUR_SERVER_IP`. Wait for it to resolve (`ping eia.yourdomain.com`) before you enable HTTPS in step 7.

---

## 3. Add the deployment files to the project

Dokploy works best with a **Dockerfile** build for Laravel. Create the following files in the project root.

### 3.1 `Dockerfile`

```dockerfile
# ---------- Stage 1: build frontend assets ----------
FROM node:22-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci

# Tailwind scans the project for class names, so copy the full source
COPY . .
RUN npm run build


# ---------- Stage 2: PHP application ----------
FROM serversideup/php:8.4-fpm-nginx

# App lives in /var/www/eia inside the container (isolated from the host and other apps).
# APP_BASE_DIR tells the Laravel startup automations where the app is;
# NGINX_WEBROOT points Nginx at Laravel's public folder.
# The PHP_* values are production settings read by the serversideup image.
ENV APP_BASE_DIR=/var/www/eia \
    NGINX_WEBROOT=/var/www/eia/public \
    PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=20M \
    PHP_POST_MAX_SIZE=100M \
    PHP_MEMORY_LIMIT=256M \
    PHP_MAX_EXECUTION_TIME=120

USER root
WORKDIR /var/www/eia

# Install PHP dependencies first (better layer caching)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Copy the application source
COPY . .

# Copy the compiled Vite assets from stage 1
COPY --from=assets /app/public ./public

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/app/private storage/app/public \
       storage/framework/cache storage/framework/sessions storage/framework/views \
       storage/logs bootstrap/cache \
    && chown -R www-data:www-data /var/www/eia

USER www-data

# serversideup fpm-nginx listens on 8080
EXPOSE 8080

# Laravel's built-in /up route: Dokploy (Docker Swarm) waits for "healthy" before
# switching traffic, giving zero-downtime deploys and auto-restart on failure.
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 \
    CMD curl -fsS http://localhost:8080/up || exit 1
```

> **Why `/var/www/eia`?** It is a path *inside this container only*. Every Dokploy app has its own isolated filesystem, so it can't clash with other sites on the server (even ones using `/var/www/html`). The two `ENV` lines above are required: without them Nginx serves a 404 and the startup migrations don't run.

### 3.2 `.dockerignore`

```
.git
.env
.env.*
!.env.example
node_modules
vendor
public/build
public/hot
public/storage
storage/logs/*
storage/framework/cache/*
storage/framework/sessions/*
storage/framework/views/*
storage/app/private/*
storage/app/public/*
database/*.sqlite
tests
.phpunit.cache
.idea
.vscode
*.log
```

### 3.3 Required code change: trust the Traefik proxy

Traefik terminates HTTPS and forwards plain HTTP to the container. If Laravel doesn't trust the proxy, it generates `http://` URLs. That causes mixed-content CSS/JS, broken redirects and `419` errors on forms.

Edit `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(at: '*');   // ← add this line

    $middleware->alias([
        'profile.complete' => EnsureProfileComplete::class,
    ]);
})
```

---

## 4. Push the code to Git

The project folder isn't a Git repository yet. Dokploy pulls code from GitHub, GitLab, Bitbucket, Gitea or any Git URL.

```bash
cd acresal
git init
git add .
git commit -m "chore: initial commit with Dokploy deployment files"
git branch -M main
git remote add origin git@github.com:YOUR_ORG/acresal.git   # create a PRIVATE repo first
git push -u origin main
```

Confirm that `.env`, `vendor/` and `node_modules/` were **not** committed (they're already in `.gitignore`).

> If you can't use Git, Dokploy also has a **Drop** source type where you upload a `.zip` of the project. You lose auto-deploy on push, though.

Connect the Git provider in Dokploy: **Settings → Git → GitHub → Create GitHub App**, then install it on the repository.

---

## 5. Create the MySQL database in Dokploy

1. **Projects → Create Project**, named `acresal`.
2. Inside the project: **Create Service → Database → MySQL**.
   - Name: `acresal-db`
   - Database name: `acresal`
   - User: `acresal`
   - Password: generate a strong one
   - Root password: generate a strong one
   - Docker image: `mysql:8`
3. Click **Deploy** and wait until it shows *Running*.
4. Open the database's **General** tab and copy the **Internal Host** (looks like `acresal-db-xxxxxx`). The app connects using this hostname on port `3306`.

> Don't expose the database port publicly. The app reaches it over Dokploy's internal Docker network.

---

## 6. Create the application in Dokploy

1. In the `acresal` project: **Create Service → Application**, named `acresal-app`.
2. **General → Provider:** GitHub → select the repository and branch `main`.
3. **Build Type:** `Dockerfile`
   - Docker File: `Dockerfile`
   - Docker Context Path: `.`
4. Save.

### 6.1 Environment variables

Generate an app key on your local machine first:

```bash
php artisan key:generate --show
# copy the output: base64:xxxxxxxx...

# No PHP installed locally? Either of these works too (prefix the output with "base64:"):
openssl rand -base64 32                                   # Git Bash / Linux / macOS
$b = New-Object byte[] 32; [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b); [Convert]::ToBase64String($b)   # PowerShell
```

Then open **Environment** in the app and paste the following, replacing the placeholders:

```env
APP_NAME="ACReSAL EIA Portal"
APP_ENV=production
APP_KEY=base64:PASTE_GENERATED_KEY_HERE
APP_DEBUG=false
APP_URL=https://eia.yourdomain.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

# Logs go to stdout/stderr so they show in Dokploy's Logs tab
LOG_CHANNEL=stderr
LOG_LEVEL=warning
LOG_DEPRECATIONS_CHANNEL=null

# Database (internal host from step 5)
DB_CONNECTION=mysql
DB_HOST=acresal-db-xxxxxx
DB_PORT=3306
DB_DATABASE=acresal
DB_USERNAME=acresal
DB_PASSWORD=YOUR_DB_PASSWORD

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_PATH=/
SESSION_DOMAIN=null

CACHE_STORE=database
QUEUE_CONNECTION=database
BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local

# Mail: notifications are sent synchronously, so these MUST be valid
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.your-provider.com
MAIL_PORT=587
MAIL_USERNAME=YOUR_SMTP_USER
MAIL_PASSWORD=YOUR_SMTP_PASSWORD
MAIL_FROM_ADDRESS="no-reply@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"

# serversideup/php automations: run on every container start
AUTORUN_ENABLED=true
AUTORUN_LARAVEL_MIGRATION=true
AUTORUN_LARAVEL_STORAGE_LINK=false
```

What the autorun settings do: each deploy runs `php artisan migrate --force` and caches config, routes and views (`config:cache`, `route:cache`, `view:cache`) before the web server starts.

> No SMTP yet? Set `MAIL_MAILER=log` temporarily so status changes don't throw errors. Emails then go to the logs instead of being delivered.

### 6.2 Persistent storage for uploads (critical)

Containers are replaced on every deploy, so without a volume **every uploaded document is lost on redeploy**.

Go to **Advanced → Volumes / Mounts → Add Volume**:

| Field | Value |
|---|---|
| Mount type | Volume |
| Volume name | `acresal-storage` |
| Mount path | `/var/www/eia/storage/app` |

This keeps `storage/app/private/applications/**` (stamps, signatures, EIA documents, receipts, reports and certificates) across deploys.

### 6.3 Health check (already built in)

The `Dockerfile` defines a `HEALTHCHECK` against `/up`, so you don't need to configure anything in Dokploy. On each deploy, Swarm waits for the new container to report *healthy* before it switches traffic over, and it restarts the container if the check keeps failing.

To check the status on the server: `docker ps`. The STATUS column shows `(healthy)`.

> Leave **Advanced → Swarm Settings → Health Check** empty. A value there overrides the Dockerfile one.

---

## 7. Attach the domain and HTTPS

Go to **Domains → Add Domain**:

| Field | Value |
|---|---|
| Host | `eia.yourdomain.com` |
| Path | `/` |
| Container Port | `8080` |
| HTTPS | On |
| Certificate | Let's Encrypt |

Save. Traefik requests the certificate automatically, which works once DNS (step 2) points at the server.

---

## 8. Deploy

Click **Deploy** and follow progress in **Deployments → logs**. A good build:

1. Runs `npm ci` and `npm run build` (Vite outputs `public/build/manifest.json`)
2. Runs `composer install --no-dev`
3. On start: waits for the DB, runs migrations and caches config, routes and views
4. Nginx and PHP-FPM start on port 8080

Check `https://eia.yourdomain.com/up`, which should return a green "Application up" page. Then open `https://eia.yourdomain.com`, which should redirect to `/login`.

---

## 9. First-time setup: seed data and secure the super admin

In the app's **General** tab (or **Logs**), open **Terminal** for the running container and run:

```bash
php artisan db:seed --force
```

This creates the super admin, document types, Nigerian states and LGAs, and EIA categories.

**Immediately** change the default super admin password:

```bash
php artisan tinker
>>> $u = App\Models\User::where('email', 'superadmin@example.com')->first();
>>> $u->email = 'admin@yourdomain.com';
>>> $u->password = 'A-Strong-Unique-Password!';   // hashed by the model cast
>>> $u->save();
>>> exit
```

Then log in at `/login` with the new credentials.

> Only run `db:seed` once. The seeders use `updateOrCreate`, but re-running `SuperAdminSeeder` **resets the super admin password to `password`**.

---

## 10. Auto-deploy on push

In the app's **General** tab, turn on **Autodeploy**. With the GitHub App connected, every push to `main` rebuilds and redeploys. Migrations run automatically through `AUTORUN_LARAVEL_MIGRATION`.

Other providers: copy the **Webhook URL** from the **Deployments** tab and add it as a push webhook in your Git host.

---

## 11. Backups

### Database

1. **Settings → S3 Destinations →** add an S3-compatible bucket (AWS S3, Cloudflare R2, Backblaze B2, Wasabi or MinIO).
2. Open `acresal-db` → **Backups → Create Backup**, choose the destination and a schedule such as `0 2 * * *` (daily at 02:00).
3. Run **Test** or a manual backup once to confirm it works.

### Uploaded files

The `acresal-storage` volume holds legally significant documents and certificates. Back it up too, using either:

- Dokploy **Volume Backups** (Advanced → Volume Backups) to the same S3 destination, or
- a cron job on the host:

```bash
# /etc/cron.d/acresal-storage-backup
0 3 * * * root docker run --rm -v acresal-storage:/data -v /root/backups:/backup alpine \
  tar czf /backup/acresal-storage-$(date +\%F).tar.gz -C /data . && \
  find /root/backups -name 'acresal-storage-*.tar.gz' -mtime +14 -delete
```

---

## 12. Day-to-day operations

Run these from the container **Terminal** in Dokploy:

| Task | Command |
|---|---|
| Run pending migrations manually | `php artisan migrate --force` |
| Clear cached config after env changes | `php artisan optimize:clear && php artisan optimize` |
| Maintenance mode on/off | `php artisan down` / `php artisan up` |
| Inspect a user | `php artisan tinker` |
| View logs | Dokploy → app → **Logs** tab (we log to stderr) |

**After changing environment variables**, click **Redeploy**. Config is cached at startup, so a running container doesn't pick up the new values.

---

## 13. Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| Page loads without CSS/JS, console shows mixed-content errors | Proxy not trusted. Add `trustProxies(at: '*')` (step 3.3) and check that `APP_URL` starts with `https://` |
| `419 Page Expired` / "Your session expired" on every form | Same as above, or `SESSION_SECURE_COOKIE=true` while browsing over plain HTTP |
| `Vite manifest not found` | Asset build failed or `public/build` wasn't copied. Check the build logs for `npm run build` errors |
| 500 error, `SQLSTATE[HY000] [2002]` | Wrong `DB_HOST`. Use the database's **Internal Host**, not `localhost` or `127.0.0.1` |
| "Your uploaded files exceed the maximum allowed size" | Raise `PHP_POST_MAX_SIZE` / `PHP_UPLOAD_MAX_FILE_SIZE` (in the Dockerfile `ENV` or as app env vars) and redeploy |
| 500 error when an admin sends a decision or certificate | SMTP failure (mail is sent synchronously). Fix the `MAIL_*` values or set `MAIL_MAILER=log` |
| Uploaded documents vanish after a deploy | Volume missing or mounted at the wrong path. It must be `/var/www/eia/storage/app` |
| `Permission denied` writing to `storage/` | The volume was created with root ownership. Run `docker exec -u root <container> chown -R www-data:www-data /var/www/eia/storage` on the host |
| Let's Encrypt certificate not issued | DNS doesn't point to the server yet, or port 80 is blocked. Check the Traefik logs in Dokploy |
| Blank page with `APP_DEBUG=false` | Check the **Logs** tab. Never turn on `APP_DEBUG=true` in production for longer than a quick diagnosis |

---

## 14. Future: background queue worker (only if needed)

Right now every notification is sent inside the web request. If you later make notifications queued (`implements ShouldQueue`) to speed up responses, add a second **Application** in Dokploy that reuses the same repo, Dockerfile and environment variables:

- **Advanced → Run Command:** `php artisan queue:work --tries=3 --max-time=3600`
- Set `AUTORUN_ENABLED=false` for this one, since the web app already runs migrations
- Mount the same `acresal-storage` volume
- No domain

If you add scheduled tasks to `routes/console.php`, use Dokploy **Schedules** (app → Schedules) to run `php artisan schedule:run` every minute.

---

## Pre-launch checklist

- [ ] `Dockerfile` and `.dockerignore` added, `trustProxies` change made in `bootstrap/app.php`
- [ ] Code in a **private** Git repo, with no `.env` committed
- [ ] MySQL service running; app uses its internal host
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` set, `APP_URL` uses `https://`
- [ ] Volume mounted at `/var/www/eia/storage/app`
- [ ] Domain added with Let's Encrypt; `/up` returns OK over HTTPS
- [ ] `php artisan db:seed --force` run **once**
- [ ] Default super admin email and password changed
- [ ] SMTP tested (trigger a status change and confirm the email arrives)
- [ ] Database **and** storage-volume backups scheduled and test-restored
- [ ] Port 3000 closed after the Dokploy panel has its own domain
