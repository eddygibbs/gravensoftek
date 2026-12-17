# Gravensoft: start here

This folder is the complete Gravensoft website and Academy:

- **the code** (the `main` branch, latest version);
- **the database** with all the current content (pages, team, services, projects, blog, the 8 Academy courses with lessons, intakes, demo learners and demo payments): `database/gravensoft-database.sql`;
- **the uploaded files** (one demo payment proof), already in `storage/private/`.

All the learner accounts and payments are demo data. Personal details were removed.

The project's own `README.md` has full details (code map, admin guide, test accounts). Below are the quickest ways to get it running.

---

## Option A: Docker on your PC

You need Docker Desktop. Open a terminal **in this folder**, then:

**1. Start it** (the first build takes a few minutes):
```
docker compose -f docker-compose.yml -f docker-compose.local.yml --env-file .env.local up -d --build
```
On first start the app creates a fresh database by itself. Wait until this shows `[init] ready`:
```
docker compose -f docker-compose.yml -f docker-compose.local.yml --env-file .env.local logs app
```

**2. Load the real content** over the fresh database:
```
docker compose -f docker-compose.yml -f docker-compose.local.yml --env-file .env.local cp database/gravensoft-database.sql db:/tmp/gravensoft.sql
docker compose -f docker-compose.yml -f docker-compose.local.yml --env-file .env.local exec db sh -c 'MYSQL_PWD=$MYSQL_PASSWORD mysql -u$MYSQL_USER < /tmp/gravensoft.sql'
docker compose -f docker-compose.yml -f docker-compose.local.yml --env-file .env.local cp storage/private/. app:/var/www/html/storage/private/
docker compose -f docker-compose.yml -f docker-compose.local.yml --env-file .env.local restart app
```

**3. Open** http://localhost:8088 (admin console: http://localhost:8088/admin/).

`.env.local` is set to `APP_ENV=local`, so the test logins below work. Its database passwords are for your PC only.

---

## Option B: WAMP / XAMPP (plain PHP)

You need PHP **8.4.28 or newer** with `pdo_mysql`, `gd`, `mbstring`, `fileinfo`, `intl` and `openssl`, MySQL 8 (or MariaDB 10.5+), and Apache with `mod_rewrite` and `mod_headers`.

1. Copy this folder into the web root, e.g. `C:\wamp64\www\gravensoft`.
2. Import `database/gravensoft-database.sql`: in phpMyAdmin go to **Import**, choose the file and click **Go**. It creates the `gravensoft` database by itself. From the command line, use `mysql -u <user> -p --default-character-set=utf8mb4 < database/gravensoft-database.sql`.
3. Open http://localhost/gravensoft/

The defaults use WAMP's standard MySQL login and the `gravensoft` database on 127.0.0.1. For other database details, create `includes/config.local.php` (see `README.md`, section 1).

---

## Test logins (local only)

| Where | Email | Password |
|---|---|---|
| Admin console `/admin/` | admin@gravensoft.tech | Gravensoft@2026 |
| Admin console `/admin/` | ops@gravensoft.tech | Ops@Gravensoft26 |
| Instructor studio `/learn/` | gibson@gravensoft.tech (also benard@, imran@) | Teach@Gravensoft26 |
| Learner portal `/learn/` | student@gravensoft.tech | Learn@Gravensoft26 |
| Learner portal `/learn/` | sarah.nambi@gravensoft.tech | Sarah@Academy26 |

These are the published test passwords from `README.md`. On a production deployment (`APP_ENV=production`), the app replaces them on its first start. The admin then gets `ADMIN_PASSWORD`, or a random password printed once in the app's log.

---

## Deploying on your VPS (Coolify)

1. Push the code to your own **private** GitHub repository. Leave out the `database` folder: keep it on your PC. (`.env.local` is skipped by Git automatically.)
2. In Coolify: **+ New → Private Repository (with GitHub App)** → pick the repo → **Build Pack: Docker Compose**, file `/docker-compose.yml`.
3. **Environment Variables:** set `SITE_URL` (e.g. `https://gravensoft.partner.77.216.174.76.sslip.io`) and `ADMIN_PASSWORD` (12+ characters). Coolify generates the two database passwords itself.
4. **Domain:** set it on the `app` service, the same address as `SITE_URL`.
5. **Deploy.** The app builds an empty site with the default content.
6. **Load the real content** from your PC:
   ```
   scp -i partner_gravensoft -P 2202 database/gravensoft-database.sql dev@77.216.174.76:~/
   ssh -i partner_gravensoft -p 2202 dev@77.216.174.76
   docker ps --format "{{.Names}}" | grep ^db-
   docker cp ~/gravensoft-database.sql <db-container-name>:/tmp/gravensoft.sql
   docker exec <db-container-name> sh -c 'MYSQL_PWD=$MYSQL_PASSWORD mysql -u$MYSQL_USER < /tmp/gravensoft.sql'
   rm ~/gravensoft-database.sql
   ```
   Then **Restart** the app in Coolify.

Everything else (email over SMTP, backups, moving content) is in `README.md`, under "Running in Docker".
