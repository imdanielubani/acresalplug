# Deploy Guide: VPS + Dokploy

This guide deploys the **EIA application** (Laravel 13, PHP 8.4, Vite + Tailwind 4) to a VPS managed with **Dokploy**.

## How the app is built

You don't need to write any Docker configuration. The repository already has a production `Dockerfile`:

| Piece | What it does |
|---|---|
| **Stage 1 (`node:22-alpine`)** | Runs `npm ci` and `npm run build` to compile the Vite/Tailwind assets into `public/build` |
| **Stage 2 (`serversideup/php:8.4-fpm-nginx`)** | Runs `composer install --no-dev` and copies the compiled assets in. Nginx and PHP-FPM run in one container. |
| **App path in container** | `/var/www/eia` |
| **Listening port** | **8080**. In Dokploy, the domain must point to this port. |
| **Health check** | `GET /up` (Laravel's built-in route). Dokploy waits for "healthy" before switching traffic, so deploys have no downtime. |
| **HTTPS** | Traefik (built into Dokploy) handles HTTPS. `bootstrap/app.php` already has `trustProxies(at: '*')`, so URLs, cookies and redirects use `https`. |
| **PHP limits** | Upload 20 MB per file, 100 MB per request, 256 MB memory, 120 s execution time |

Things the app depends on at runtime:

- **A database**: MySQL 8 or PostgreSQL. Sessions, cache, queue jobs and notifications are all stored in the database.
- **Persistent file storage**: uploaded documents, stamps, signatures, certificates and receipts are saved to `storage/app/private` on the `local` disk. **This folder must be on a volume, or every upload is lost on the next deploy.**
- **SMTP mail**: notifications (`ApplicationStatusUpdated`, `AdminApplicationActivity`) send mail **synchronously**. `WorkflowNotifier` catches send failures and logs a warning, so actions still succeed, but without working SMTP no emails go out and a slow mail server slows down those requests.
- **No scheduler** is needed, because `routes/console.php` has no scheduled tasks. A queue worker is optional (see step 9).

---

## 1. Prepare the VPS

**Minimum:** 2 vCPU, 2 GB RAM (4 GB recommended), 30 GB disk, Ubuntu 22.04 or 24.04 LTS, a public IPv4 address.

SSH in as root and update the system:

```bash
ssh root@YOUR_SERVER_IP
apt update && apt upgrade -y
```

Open the firewall ports Dokploy needs:

```bash
ufw allow 22/tcp     # SSH
ufw allow 80/tcp     # HTTP (Let's Encrypt challenge + redirect)
ufw allow 443/tcp    # HTTPS
ufw allow 3000/tcp   # Dokploy panel (close later, see step 11)
ufw enable
```

> Ports 80, 443 and 3000 must be free. Uninstall any Apache, Nginx or other panel already on the server.

If your VPS has 2 GB RAM or less, add swap. The Docker build (npm + composer) can run out of memory without it:

```bash
fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

## 2. Install Dokploy

```bash
curl -sSL https://dokploy.com/install.sh | sh
```

This installs Docker, initialises Docker Swarm, and starts Dokploy, Traefik, Postgres (Dokploy's own) and Redis.

Open `http://YOUR_SERVER_IP:3000` and create the admin account.

## 3. Point your domain at the server

At your DNS provider, add:

| Type | Name | Value |
|---|---|---|
| A | `eia` (or `@`) | `YOUR_SERVER_IP` |
| A | `panel` (optional, for the Dokploy dashboard) | `YOUR_SERVER_IP` |

Wait until `ping eia.yourdomain.com` resolves to your IP. Let's Encrypt can't issue a certificate until it does.

## 4. Push the code to Git

Dokploy deploys from a Git provider (GitHub, GitLab, Bitbucket, Gitea, or any Git URL). This folder is not a Git repository yet:

```bash
git init
git add .
git commit -m "chore: initial commit"
git branch -M main
git remote add origin git@github.com:YOUR_ORG/eia-app.git
git push -u origin main
```

`.gitignore` and `.dockerignore` already exclude `.env`, `vendor`, `node_modules` and `public/build`, so no secrets or build output get committed.

In Dokploy, go to **Settings → Git → GitHub** and connect your GitHub account or the GitHub App so Dokploy can read the repo.

## 5. Create the project and database

1. Go to **Projects → Create Project** and name it `EIA`.
2. Inside the project, click **Create Service → Database → MySQL** (version 8.x). PostgreSQL also works.
   - Name: `eia-db`
   - Database name: `eia`
   - User: `eia`
   - Password: generate a strong one
3. Click **Deploy** on the database.
4. Open the database's **General** tab and copy the **Internal Host**, for example `eia-eiadb-xxxxxx`. The app uses this host name to reach the database over Dokploy's internal network.

> Do **not** set an "External Port" on the database unless you need to reach it from outside. Keep it private.

## 6. Create the application

1. In the same project, click **Create Service → Application** and name it `eia-app`.
2. Under **Provider**, choose GitHub, then your repository, then branch `main`.
3. Under **Build Type**, choose **Dockerfile**.
   - Dockerfile path: `Dockerfile`
   - Docker context path: `.`
4. Save.

## 7. Environment variables

Generate an app key. Either command works (the second one needs no PHP, so you can run it on the VPS):

```bash
php artisan key:generate --show
# or
echo "base64:$(openssl rand -base64 32)"
```

Paste the following into the application's **Environment** tab, filling in your own values:

```dotenv
APP_NAME="EIA Portal"
APP_ENV=production
APP_KEY=base64:PASTE_GENERATED_KEY_HERE
APP_DEBUG=false
APP_URL=https://eia.yourdomain.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file

BCRYPT_ROUNDS=12

# Send logs to the container output so they appear in Dokploy → Logs
LOG_CHANNEL=stderr
LOG_LEVEL=warning
LOG_DEPRECATIONS_CHANNEL=null

# Database: use the Internal Host from step 5
DB_CONNECTION=mysql
DB_HOST=eia-eiadb-xxxxxx
DB_PORT=3306
DB_DATABASE=eia
DB_USERNAME=eia
DB_PASSWORD=YOUR_DB_PASSWORD
# For PostgreSQL instead: DB_CONNECTION=pgsql, DB_PORT=5432

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

# SMTP is required: notifications are sent synchronously
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.yourprovider.com
MAIL_PORT=587
MAIL_USERNAME=YOUR_SMTP_USER
MAIL_PASSWORD=YOUR_SMTP_PASSWORD
MAIL_FROM_ADDRESS="no-reply@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"

# serversideup image automations: run on every container start
AUTORUN_ENABLED=true
AUTORUN_LARAVEL_STORAGE_LINK=true
AUTORUN_LARAVEL_MIGRATION=true
AUTORUN_LARAVEL_OPTIMIZE=true

VITE_APP_NAME="${APP_NAME}"
```

What `AUTORUN_*` does: every time the container starts, the serversideup image runs `php artisan storage:link`, `php artisan migrate --force` and `php artisan optimize` (caches config, routes, views and events). You never need to run migrations by hand.

> **Important:** Because config is cached at startup, changing an environment variable only takes effect after a **Redeploy** or **Restart** of the application.

## 8. Persistent storage (required)

Under the application's **Advanced → Volumes / Mounts**, add a mount:

| Field | Value |
|---|---|
| Mount type | **Volume** |
| Volume name | `eia-storage` |
| Mount path | `/var/www/eia/storage/app` |

This keeps every uploaded file (`storage/app/private/...` and `storage/app/public/...`) across deploys and restarts.

Use a **named volume**, not a bind mount. On first use, Docker copies the image's folder structure and `www-data` ownership into the volume, so PHP can write to it. If you choose a bind mount to a host path instead, run `chown -R 33:33 /your/host/path` on the server first. 33 is `www-data` inside the container.

## 9. Domain and HTTPS

Under the application's **Domains → Add Domain**, set:

| Field | Value |
|---|---|
| Host | `eia.yourdomain.com` |
| Path | `/` |
| Container Port | **`8080`** |
| HTTPS | On |
| Certificate | Let's Encrypt |

Save. Traefik requests the certificate automatically.

## 10. Deploy

1. Click **Deploy** on the application.
2. Watch the **Deployments** log. The build takes 2–5 minutes the first time: npm install, Vite build, composer install.
3. When the container is **healthy** (that is, `/up` returns 200), open `https://eia.yourdomain.com`. It should redirect to `/login`.

### Seed the reference data (first deploy only)

Open the application's **Docker Terminal** (or SSH and run `docker exec -it <container> sh`), then:

```bash
cd /var/www/eia
php artisan db:seed --force
```

This seeds the Super Admin, document types, Nigerian states, LGAs and EIA categories.

> ⚠️ **Security:** The seeder creates `superadmin@example.com` with password **`password`**. Log in **right away**, then change the email and password.
> Don't re-run the full `db:seed` later. `SuperAdminSeeder` uses `updateOrCreate` and would **reset the Super Admin password back to `password`**. To re-run just one seeder, use `php artisan db:seed --class=CategorySeeder --force`.

### Optional: queue worker

Notifications currently send synchronously, so no worker is required. If you later make a notification or job `ShouldQueue`, add a second **Application** in Dokploy that uses the same repo, Dockerfile, env vars and storage volume, with no domain. Set its command override to:

```bash
php /var/www/eia/artisan queue:work --tries=3 --max-time=3600
```

Also set `AUTORUN_ENABLED=false` on the worker so it doesn't run migrations at the same time as the web container.

## 11. Auto-deploy on push

- **GitHub provider:** In the application's **General** tab, turn on **Auto Deploy**. Every push to `main` then rebuilds and redeploys.
- **Other Git providers:** Copy the **Webhook URL** from the **Deployments** tab and add it as a push webhook in your Git host.

## 12. Hardening and maintenance

**Secure the panel:** In **Settings → Server → Domain**, assign `panel.yourdomain.com` to the Dokploy panel with HTTPS. Then close the raw port:

```bash
ufw delete allow 3000/tcp
```

**Backups:**
- **Database:** In the database service, open **Backups**, add an S3 destination (AWS, Cloudflare R2, Backblaze, etc.) under **Settings → S3 Destinations**, and schedule daily backups.
- **Uploaded files:** Back up the `eia-storage` volume, for example with a nightly cron on the host:

```bash
docker run --rm -v eia-storage:/data -v /root/backups:/backup alpine \
  tar czf /backup/eia-storage-$(date +%F).tgz -C /data .
```

**Monitoring:** Use the application's **Logs** tab. Laravel logs go there because `LOG_CHANNEL=stderr`. The **Monitoring** tab shows CPU and RAM.

**Rollback:** Open **Deployments**, find a previous successful deployment, and click **Rollback**. This doesn't undo migrations, so write reversible ones.

**Maintenance mode:** From the Docker Terminal, run `php artisan down` and later `php artisan up`. A redeploy also clears it.

## 13. Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| **Bad Gateway / 404 from Traefik** | The domain's Container Port isn't `8080`, or the container is still starting. Check the Deployments and Logs tabs. |
| **Container keeps restarting (unhealthy)** | `/up` is failing. The usual causes are a missing or wrong `APP_KEY`, or the DB is unreachable. Check `DB_HOST`: it must be the **Internal Host**, not `127.0.0.1`. |
| **`SQLSTATE[HY000] [2002]`** | Wrong `DB_HOST`, or the database service isn't deployed. Both services must be in the same Dokploy project or network. |
| **Mixed-content warnings / http:// links** | `APP_URL` must start with `https://`. Redeploy after changing it. |
| **"419 Page Expired" on login** | `SESSION_SECURE_COOKIE=true` while you browse over plain http. Use the https domain. |
| **Uploads disappear after deploy** | The volume isn't mounted at `/var/www/eia/storage/app` (step 8). |
| **`Permission denied` writing to storage** | You're using a bind mount owned by root. Run `chown -R 33:33` on the host path, or switch to a named volume. |
| **No emails arriving** | SMTP is misconfigured. Failures are logged as `Failed to notify ...` warnings. Check the `MAIL_*` variables and the Logs tab. |
| **"Uploaded files exceed the maximum allowed size"** | The request is over the PHP limits. Raise `PHP_UPLOAD_MAX_FILE_SIZE` and `PHP_POST_MAX_SIZE`. You can set them as env vars in Dokploy, which override the Dockerfile defaults. |
| **Env change not taking effect** | Config is cached at startup. **Redeploy** or **Restart** the app. |
| **Build killed / exit code 137** | The VPS ran out of RAM during the build. Add swap (step 1) or upgrade the VPS. |

---

### Quick checklist

- [ ] VPS ready, ports 80/443/3000 open, swap added if RAM ≤ 2 GB
- [ ] Dokploy installed, admin account created
- [ ] DNS A record points to the VPS
- [ ] Code pushed to Git, provider connected in Dokploy
- [ ] MySQL service deployed, Internal Host copied
- [ ] Application created (Dockerfile build type)
- [ ] Env vars set (`APP_KEY`, `APP_URL=https://…`, `DB_*`, `MAIL_*`, `AUTORUN_*`)
- [ ] Volume `eia-storage` → `/var/www/eia/storage/app`
- [ ] Domain added with container port **8080** + Let's Encrypt
- [ ] Deployed and healthy
- [ ] `php artisan db:seed --force` run once
- [ ] Super Admin email and password changed
- [ ] Auto-deploy on, DB backups scheduled, port 3000 closed
