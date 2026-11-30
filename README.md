# Magnificent Mongolia — Travel Website

A fully dynamic travel-agency website: **one Laravel app** that serves the
REST API, the admin API and the **Vue 3 single-page frontend** (built with
Vite) from a single server — `php artisan serve` on port 8000 is all you
need.

| Piece            | Stack                               | Where                               |
|------------------|-------------------------------------|-------------------------------------|
| Backend + API    | **Laravel 13**, MySQL (SQLite OK)   | `app/`, `routes/api.php`            |
| Frontend (SPA)   | **Vue 3 + Vite** + Tailwind CSS     | `resources/js/`, built to `public/build` |
| Admin panel      | Vue, same SPA at `/admin`           | `resources/js/pages/admin/`         |

Everything on the public site — tours, itineraries, prices, departure dates,
blog posts, testimonials, static pages, contact details, social links, the
homepage hero and stats — lives in the database and is editable from the
admin panel. No content is hard-coded.

## Features

**Public site**
- Editorial, photo-led design: full-screen hero, destination mosaic,
  feature section, dark discover band, travel-guide hub, testimonials
- `/tours` with live filters (join/private, theme, duration, destination),
  search, sorting and pagination — all URL-driven
- `/tours/{slug}`: overview, highlights, day-by-day itinerary accordion,
  an interactive **route map** (Leaflet + OpenStreetMap, numbered day
  stops), prices, departures, included/excluded, reviews and a working
  booking form
- `/trip-calendar`, `/blogs` (+ categories), `/about-mongolia` with the
  58-destination grid, `/about-us`, `/car-rental`, `/contact`

**API** — all under `/api`:
`GET /home`, `GET /tours` (filters: `type, category, destination, duration,
search, sort, page`), `GET /tours/{slug}`, `GET /tour-filters`,
`GET /departures`, `GET /posts`, `GET /posts/{slug}`, `GET /post-categories`,
`GET /testimonials`, `GET /pages/{slug}`, `GET /settings`,
`POST /bookings`, `POST /contact`

**Admin panel** at `/admin` (token-authenticated `/api/admin/*`):
dashboard, full tour editor with a **rich text editor** (TipTap) and a
**click-on-the-map coordinate picker** for the day-by-day route, blog
posts, categories, destinations (map picker too), testimonials, pages,
site settings, and inboxes for bookings and contact messages.

## Quick start

Requirements: PHP ≥ 8.3, Composer, Node ≥ 20, MySQL 8+ (or MariaDB 10.6+).

```bash
composer install
cp .env.example .env         # MySQL is the default connection
php artisan key:generate

# create the database, then set DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env
mysql -u root -e "CREATE DATABASE mmongolia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed   # 36 real tours, 58 destinations, blogs, settings

npm install
npm run build                # builds the SPA into public/build

php artisan serve            # EVERYTHING on http://localhost:8000
```

Site: <http://localhost:8000> · Admin: <http://localhost:8000/admin>
(login `admin@example.com` / `password` — change it after first login).

> Prefer a zero-setup database? Set `DB_CONNECTION=sqlite` in `.env` and run
> `touch database/database.sqlite` instead of creating a MySQL database.

**Frontend development with hot reload:** keep `php artisan serve` running
and start `npm run dev` in a second terminal — Vite serves the assets with
HMR and the Blade shell picks them up automatically. `npm run build` again
for production assets.

### Түргэн эхлүүлэх (Монгол)

1. `composer install`, `cp .env.example .env`, `php artisan key:generate`.
2. MySQL-д `mmongolia` сан үүсгээд `.env`-ийн `DB_*` утгуудаа тохируулна.
3. `php artisan migrate --seed`
4. `npm install`, дараа нь `npm run build`
5. `php artisan serve` — сайт, админ, API бүгд <http://localhost:8000>
   дээр. Админ: <http://localhost:8000/admin>
   (`admin@example.com` / `password`).

Хөгжүүлэлтийн үед хоёр дахь терминалд `npm run dev` ажиллуулбал Vite
hot-reload хийнэ. Бүх контент админ панелээс удирдагдана; сайтын нэр,
утас, имэйл, сошиал холбоос, нүүрний гарчиг/зургийг **Settings** хэсгээс
солино.

## Deploying to an Ubuntu server

Tested on Ubuntu 24.04 (22.04 works too). You need a fresh server with
root/sudo access and a domain whose A record (and `www`) points at it.

**1. First-time setup** — one command on the server:

```bash
curl -fsSL https://raw.githubusercontent.com/nuidea77/travel/claude/ijilhen-buren-dynamic-website-jzy171/deploy/server-setup.sh -o server-setup.sh
sudo bash server-setup.sh mmongolia.com you@example.com
```

It installs nginx, PHP 8.3-FPM (+ opcache), MySQL, Node 22 and Composer;
creates the `mmongolia` database with a random password; clones the code
to `/var/www/mmongolia`; writes a production `.env` (`APP_DEBUG=false`,
https `APP_URL`); builds the frontend, migrates and seeds the content;
configures nginx (`deploy/nginx.conf`), a Let's Encrypt certificate with
auto-renewal and the firewall; and prints the admin login it generated
(also stored in `/root/.mmongolia-credentials`, root-only).

DNS not pointing at the server yet? Run with `SKIP_SSL=1` and later:
`sudo certbot --nginx -d mmongolia.com -d www.mmongolia.com --redirect`,
then set `APP_URL=https://…` in `.env` and redeploy.

The repository is private? Clone it yourself to `/var/www/mmongolia`
first (deploy key or token); the script then reuses that checkout.

**2. Every update** after you push:

```bash
cd /var/www/mmongolia && sudo bash deploy/deploy.sh
```

It pulls the branch, installs dependencies without dev packages, builds
the frontend, runs migrations and rebuilds Laravel's caches inside a
short maintenance window, then reloads PHP.

Useful paths: app `/var/www/mmongolia`, logs
`storage/logs/laravel-*.log` and `/var/log/nginx/`, nginx site
`/etc/nginx/sites-available/mmongolia`.

## Protecting the production database

- **Automatic backups.** `deploy/backup.sh` dumps the database (consistent
  `mysqldump --single-transaction`, gzipped, verified) into
  `/var/backups/mmongolia` (root-only). It runs daily at 03:15 from cron
  (installed by `server-setup.sh`) and before every migration in
  `deploy.sh`. Backups older than 14 days are removed (`KEEP_DAYS`).
  Log: `/var/log/mmongolia-backup.log`.
  - Back up now: `sudo bash deploy/backup.sh manual`
- **Restore.** `sudo bash deploy/restore.sh` lists backups;
  `sudo bash deploy/restore.sh /var/backups/mmongolia/<file>.sql.gz`
  restores one. It asks you to type `RESTORE`, saves the current database
  first (a `pre-restore` backup, so a restore can be undone) and keeps the
  site in maintenance mode while it runs.
- **Destructive commands are blocked** when `APP_ENV=production`:
  `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`
  and `db:wipe` refuse to run. Use them only on your local copy.
- **Seeding is safe to repeat.** `db:seed` only creates the admin if that
  email does not exist (an existing password is never reset) and skips the
  starter content once the site has tours, so admin edits are never
  overwritten or duplicated.
- **One migration at a time.** Deploys run `migrate --isolated`, so two
  overlapping deploys cannot migrate together.
- **Keep a copy off the server.** If the server's disk dies, backups on it
  die too. Copy `/var/backups/mmongolia` elsewhere regularly, e.g. from
  your computer: `scp -r root@SERVER:/var/backups/mmongolia ./backups`.

## Going to production — security checklist

Set these before the site goes live:

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL` (https).
  Debug mode on a public server leaks stack traces and config.
- `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env` before seeding — the seeder
  refuses the default `password` when `APP_ENV=production`. Change the
  password again from **My profile** after the first sign-in.
- Serve over **HTTPS** (Strict-Transport-Security and Secure cookies switch
  on automatically for https requests).
- `npm run build` and `php artisan config:cache route:cache` on deploy.
- Run `composer audit` and `npm audit --omit=dev` from time to time.

Built-in protections: rate limits on admin login (10/min) and the public
booking / contact forms (6/min); admin sessions expire after 14 days and
end on sign-out or password reset; rich text from the admin is cleaned
by an allow-list on save and again with DOMPurify before rendering;
links from settings are restricted to http(s)/mailto/tel; CORS is limited
to `APP_URL` (+ `CORS_ALLOWED_ORIGINS`); every response carries
`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` and
`Permissions-Policy` headers.

## Content & branding

- Site identity (name, tagline, phones, email, address, socials, homepage
  hero title/image, stats) lives in the `settings` table (Admin → Settings).
- Tour, destination and blog imagery lives in `public/images/**`; the admin
  image pickers list that folder automatically
  (`app/Support/SiteImages.php`). Drop new photos there and they become
  selectable.
- Tour route maps are data-driven: every itinerary day can carry a map
  label + coordinates, edited visually in the admin (click the map to
  place a day, drag pins to adjust).

## Architecture notes

- The SPA calls the API on the same origin (`/api/...`), so there is no
  CORS and no separate frontend server or port. Admin edits appear on the
  next page load — no rebuilds needed.
- Nuxt-style ergonomics are kept via small shims
  (`resources/js/composables/nuxt-compat.ts`) and auto-imports, so pages
  read like idiomatic Nuxt even though they run as plain Vue + vue-router.
- The database is MySQL (utf8mb4); every content table is plain Laravel
  migrations, so MariaDB 10.6+ works identically and SQLite remains fine
  for quick local experiments.
- Bookings and contact messages are stored via the API and triaged in the
  admin panel (statuses: new / contacted / confirmed / cancelled).
