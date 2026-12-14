# NOVA EVENTS — Luma UI / database upgrade

PHP 8.1+, MySQL/MariaDB (XAMPP), HTML, CSS, JavaScript. Existing database: `nova_events`. This is an academic demo: no real bank payments or live cinema showtimes. Venue addresses checked in part; layouts, coordinates, prices and sessions are illustrative. Do not use this as a real ticketing service without integration with actual organizers.

## Upgrade an existing XAMPP installation (Windows)

1. Export your existing database `nova_events` using phpMyAdmin (Export > Quick > SQL) and keep a copy of your existing `C:\xampp\htdocs\afishaf` folder. Do not drop or re-import your database.
2. Extract the contents of the archive's `afisha` directory into `C:\xampp\htdocs\afishaf`, replacing application files. Keep your own uploads and private settings. If your database name or credentials differ from the defaults, configure `NOVA_DB_NAME`, `NOVA_DB_USER`, `NOVA_DB_PASSWORD`, `NOVA_DB_HOST`, `NOVA_DB_PORT` or restore your custom settings in db.php.
3. In PowerShell:

```powershell
cd C:\xampp\htdocs\afishaf
Remove-Item .\cart.php -ErrorAction SilentlyContinue
powershell -ExecutionPolicy Bypass -File .\setup-assets.ps1
```

   The asset script requires internet. It downloads Leaflet 1.9.4 and its marker images and the official TMDB logo. QR library and its license are already local; the site uses system fonts. The map's OSM tiles require internet; the verified address list works without tiles.
4. Start Apache and MySQL. Open http://localhost/afishaf/discover.php. The first request runs versioned migrations and demo schedule maintenance. Subsequent requests check a version/date marker only. Do not interrupt the initial database update. Backup before migration: existing legacy invalid date strings may require repair before conversion to DATE/DATETIME.
5. Import/refresh movie metadata as below. Records without essential movie metadata are hidden until successfully updated. Existing manually hidden/archived entries are not automatically republished. Admin can change their visibility.

## TMDB (PowerShell, with MySQL running)

Use your own credentials; do not paste them into source files, public chats, or URLs. Prefer your API Read Access Token (Bearer):

```powershell
cd C:\xampp\htdocs\afishaf
$env:TMDB_READ_TOKEN = Read-Host 'TMDB API Read Access Token'
& C:\xampp\php\php.exe .\import_movies.php 50
Remove-Item Env:TMDB_READ_TOKEN
```

If you only have a v3 API key, use `$env:TMDB_API_KEY = Read-Host 'TMDB API Key'` instead, then remove the variable afterward. The importer refreshes existing non-hidden movies and attempts up to 50 new titles. Use `import_movies.php 0 280` to refresh only Terminator 2. The API call obtains credits, trailers, release dates and translations. Kazakhstan certifications and release dates are used only when available. Missing Kazakh descriptions are clearly marked; the importer does not invent translations. Film 280 has a short editorial Kazakh fallback. TMDB votes are not IMDb votes. Image size is negotiated using configuration (w1920 if available, otherwise original).

This product uses the TMDB API but is not endorsed or certified by TMDB. https://www.themoviedb.org/

## SMTP (optional real mail, demo payment remains)

Install Composer for Windows and run `composer install` in the project directory. Configure the Apache/PHP process environment privately (not in a public web directory): `NOVA_SMTP_HOST`, `NOVA_SMTP_PORT` (587/465), `NOVA_SMTP_USER`, `NOVA_SMTP_PASSWORD`, and `NOVA_BASE_URL` (e.g. a trusted local LAN address for a phone demo). Restart Apache. Use provider-specific app password if required. No SMTP account is supplied. Until configured, tickets are available on the site; the guest recovery link must be saved. Never claim delivery if SMTP fails. A localhost URL will not work on another device.

## Pages

- `index.php` — events catalogue; `discover.php` — category navigation; `calendar.php` — events by date.
- `event.php` — metadata, dates, venue, seat selection.
- `pay.php`, `order.php`, `ticket.php` — demo checkout and QR ticket.
- `account.php`, `mytickets.php` — profile, preferences, saved tickets.
- `admin.php` — management; existing admin password is preserved.

For a new installation only, create/import `nova_events.sql` with phpMyAdmin. To create/reset the admin with a chosen password, set `NOVA_ADMIN_PASSWORD` and run `C:\xampp\php\php.exe create_admin.php` from this directory.

## Maintenance and test status

`maintenance.php` performs versioned migrations and daily rolling film demo schedules when the site is used. Expired one-off events are archived, not silently rescheduled. Existing tickets and sessions are preserved. No live background scheduler is required for local use. Legacy venues without verified addresses remain historical records and are not shown as verified. `venue_data.php` contains 15 checked address mappings; physical hall layouts and map coordinates need additional verification.

PHP and JavaScript syntax checked; responsive Discover preview checked with fixture data. A real MySQL driver/server, live TMDB credentials, configured SMTP and unrestricted network were unavailable in the build environment. End-to-end checkout, existing database migration and external delivery must be tested on your XAMPP. Some original CSS and admin labels remain; a complete internationalization and production security audit is not asserted.
