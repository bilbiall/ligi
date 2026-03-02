# cPanel Shared Hosting Deployment Guide (No Terminal on Server)

This version is for cPanel accounts where **Terminal/SSH is not available**.  
You will build everything on localhost first, then upload ready-to-run files.

## 1) What you need

- Local development machine (XAMPP/WAMP/etc.) with:
  - PHP 8.2+
  - Composer
  - Node + npm
- cPanel hosting with:
  - File Manager access
  - MySQL Database Wizard / phpMyAdmin
- Domain or subdomain already connected

## 2) Build the project locally first

From your local project folder (example: `C:\xampp\htdocs\ligi`):

```bash
composer install --no-dev --optimize-autoloader
npm install
npm run build
```

This ensures production dependencies and frontend assets are prebuilt locally.

## 3) Prepare production `.env` locally

1. Copy `.env.example` to `.env`.
2. Set production values:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://your-domain.com`
   - cPanel DB credentials (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
3. Generate app key locally:

```bash
php artisan key:generate
```

Keep this `.env` file ready for upload (do not commit it to git).

## 4) Package files to upload

Upload these folders/files from local project:

- `app/`
- `bootstrap/`
- `config/`
- `database/`
- `public/` (must include `public/build` after Vite build)
- `resources/`
- `routes/`
- `storage/`
- `vendor/` (**important** since server has no Composer terminal)
- `artisan`
- `composer.json`
- `composer.lock`
- `.env` (production-ready)

Do **not** upload:

- `node_modules/`
- `.git/`
- local cache/temp files

## 5) Upload to cPanel

1. In cPanel File Manager, create target folder (example: `/home/USERNAME/ligi-app`).
2. Upload project ZIP there and extract.
3. Confirm `vendor/` and `public/build/` exist after extraction.

## 6) Point domain document root correctly

Preferred document root:

- `/home/USERNAME/ligi-app/public`

If your hosting cannot point directly to `/public`, use `public_html` carefully:

1. Put Laravel project **outside** `public_html`.
2. Copy only Laravel `public` contents into `public_html`.
3. Edit `public_html/index.php` path references to point to your real `vendor` and `bootstrap` paths.

## 7) Database setup without terminal

1. Create DB + user via cPanel Database Wizard.
2. Import schema/data using one of these methods:
   - **Preferred:** local export SQL from phpMyAdmin after running migrations locally.
   - Alternative: import existing production SQL backup.
3. Use cPanel phpMyAdmin to import the SQL file.

> Since there is no terminal, `php artisan migrate` runs locally, then you import the SQL result on hosting.

## 8) Storage link without terminal (manual)

If `php artisan storage:link` cannot run on hosting:

- In File Manager, create symlink if supported:
  - `public/storage` → `storage/app/public`
- If symlink is blocked by host, upload user files directly under `public/storage` as a fallback.

## 9) Permissions via File Manager

Set these permissions:

- `storage/` → 775
- `bootstrap/cache/` → 775
- Files inside them → 664

## 10) Future updates (no server terminal)

For every release:

1. Pull latest code locally.
2. Run locally:

```bash
composer install --no-dev --optimize-autoloader
npm install
npm run build
```

3. If DB changes exist, run local migrations and export updated SQL.
4. Upload changed files to cPanel:
   - app/config/routes/resources/public/build/vendor (as needed)
5. Import new SQL changes through phpMyAdmin.

## 11) Quick checks after upload

- Site opens without 500 errors.
- `public/build` assets load correctly.
- Login, dashboard, and matches pages work.
- Uploaded images/files load from `public/storage` path.

---

If you want, I can add a second checklist file specifically for **“first deployment” vs “update deployment”** with copy-paste steps only.
