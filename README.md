# TaxiP Yaoundé: Taxi Fare Recommendation Platform

Mobile-friendly web app that tells you the **fair taxi fare between two places in Yaoundé**, based on prices actually paid and reported by users.

- **Live URL:** `https://YOUR-SITE.infinityfreeapp.com`  <!-- TODO: replace with your real production URL -->
- **Repository:** `https://github.com/YOUR_GITHUB_USERNAME/taxip-yaounde`  <!-- TODO -->
- **Author:** Edwin pro · CS 3203 Full Stack Web Development, Final Exam, Fall 2026

## Stack

HTML5 / CSS3 / vanilla JavaScript (`fetch()`), Leaflet map · PHP 8 (PDO) · MySQL · deployed on InfinityFree.

## What it does

1. Pick an origin, a destination, the ride type (shared seat *place* / private ride *course*) and the period (day / night).
2. **Get price** returns the recommended price, the usual range, the number of reports and a label: **community** (real reports) or **estimation** (fallback formula).
3. **I paid … FCFA** lets users report a price. The recommendation refreshes automatically afterwards.

### Business rules implemented (`api/lib/pricing.php`, `api/lib/estimate_service.php`)

| Rule | Implementation |
|---|---|
| Recommended price = median of reports for the same origin, destination, ride type and period in the last 90 days, rounded to the nearest 50 FCFA | `compute_estimate()` + `median()` + `round_to_50()` |
| Fewer than 3 reports → fallback formula, labelled as an estimation | `fallback_price()`; response has `"source": "estimate"` and a message saying it is an estimation |
| Fallback: place = 300 + 50/km beyond 3 km; course = 2000 + 250/km; night = × 1.2; distance = Haversine | `fallback_price()`, `haversine_km()` |
| Reported price between 100 and 10,000 FCFA; origin ≠ destination | PHP validation in `api/reports.php` **and** `CHECK` constraints in `db/schema.sql` |

## API

| Method & URL | Description |
|---|---|
| `GET /api/places` | List of places (`id`, `name`, `neighbourhood`, `latitude`, `longitude`) |
| `GET /api/estimate?from=ID&to=ID&type=place\|course&period=day\|night` | Recommendation as JSON |
| `POST /api/reports` | Body: `{"origin_id":1,"destination_id":2,"price":300,"ride_type":"place","period":"day"}`. Returns **201** on success, **400** with `{"error": "..."}` if invalid (429 if the rate limit is exceeded, 404 for an unknown place) |

Anti-abuse measures (see `api/reports.php`): reports far from the current recommendation (below 40% or above 300%) are rejected, and each client (hashed IP) is limited to 5 reports per hour.

## Run locally (XAMPP)

1. Copy this folder to `C:\xampp\htdocs\taxip-yaounde`. Start **Apache** and **MySQL** in the XAMPP control panel.
2. Open http://localhost/phpmyadmin, create a database named `taxip` (collation `utf8mb4_general_ci`), then import `db/schema.sql` followed by `db/seed.sql`.
3. Copy `.env.example` to `.env` and set your local values, for example:
   ```
   DB_HOST=localhost
   DB_NAME=taxip
   DB_USER=root
   DB_PASS=
   APP_SALT=any-long-random-string
   ```
   (Leave `DATABASE_URL` out, or comment it, when using the `DB_*` values.)
4. Open http://localhost/taxip-yaounde/
5. Optional unit tests: `php tests/pricing_test.php`

`.env` is ignored by Git: **no secret is ever committed**.

## Deploy on InfinityFree (summary)

1. Create the MySQL database in the InfinityFree control panel and import `db/schema.sql` then `db/seed.sql` with phpMyAdmin.
2. Upload the project files into `htdocs/` (FTP or the online file manager), including `.htaccess`.
3. Create `htdocs/.env` on the server with the InfinityFree database host, name, user and password (it is blocked from web access by `.htaccess`).
4. Open the live URL and test: places load, a price is returned, a report is accepted.

## What works / what does not

**Works:** places list, estimate with median or fallback, report submission with validation, anti-abuse checks, loading and error states, automatic refresh after a report, responsive layout, map with the two places and the straight-line route.

**Does not / limits:**
- The fallback uses straight-line distance, not the road distance, so it is only an estimation.
- Coordinates in `db/seed.sql` are approximate.
- No user accounts, so the rate limit relies on a hashed IP address (users behind the same network share the limit).
- InfinityFree may show a browser security check to non-browser clients (e.g. `curl`): test the API from the web page or a browser.
- `CHECK` constraints need MySQL 8.0.16+ or MariaDB 10.2+; the PHP validation protects the data anyway.

## Project structure

```
index.html, css/style.css, js/app.js     front end
api/places.php, estimate.php, reports.php   endpoints
api/bootstrap.php                         .env loading, PDO, JSON helpers
api/lib/pricing.php, estimate_service.php   business logic
db/schema.sql, db/seed.sql                database
tests/                                    PHP unit tests
.htaccess                                 clean API URLs, blocks .env and internal folders
```
