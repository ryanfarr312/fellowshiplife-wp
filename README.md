# FellowshipLIFE — local development

WordPress 7.2 multisite (subdirectory), Divi + Divi_Child, PHP 8.3, MariaDB 10.11.
Files from the cPanel backup dated 2026-11-30; database refreshed from HSS's dump of 2026-12-21.

| What | Where |
|---|---|
| Site | http://fellowshiplife.localhost |
| Admin | http://fellowshiplife.localhost/wp-admin (production logins work) |
| Caught email | http://localhost:8025 (Mailpit — nothing leaves your machine) |
| Database | `127.0.0.1:3307`, credentials in `.env` |

## Sites

| Blog ID | Path | Uploads folder |
|---|---|---|
| 13 | `/` (main site, Fellowship Senior Living) | `uploads/` |
| 7 | `/applewood/` | `uploads/sites/7` |
| 8 | `/fellowship-village/` | `uploads/sites/8` |
| 9 | `/friends-village/` | `uploads/sites/9` |
| 10 | `/pines-village/` | `uploads/sites/10` |
| 12 | `/riverwalk-village/` | `uploads/sites/12` |
| 14 | `/harrogate-village/` | `uploads/sites/14` |
| 1 | `/old/` | deleted (flagged in `wp_blogs`) |

Table prefix: `6j5o5k_`.

## Daily use

```bash
docker compose up -d          # start
docker compose stop           # stop
./wp plugin list              # WP-CLI (main site)
./wp plugin list --url=fellowshiplife.localhost/applewood/
```

## What differs from production (local only)

- `wp-config.php` reads DB credentials from Docker env; `WP_CACHE` off; `WP_DEBUG_LOG` on
  (→ `wp-content/debug.log`). Original: `wp-config.live.php`.
- `.htaccess` is multisite rules only. Original: `.htaccess.live`.
- `wp-content/advanced-cache.php` (NitroPack) renamed to `.live`; broken Query Monitor
  `db.php` symlink removed.
- `./local-safety.sh` also clears Divi's per-post style caches (`_et_builder_module_features_cache` etc.) — stale copies from production make Divi drop module CSS (logo/menu layout breaks).
- Deactivated by `./local-safety.sh`: NitroPack, WP Super Cache, Wordfence, Gravity Forms
  SendGrid / Zapier / Webhooks, HubSpot (leadin), ClickCease. **Re-run it after any fresh DB import.**
- URLs rewritten `https://fellowshiplifeinc.org` → `http://fellowshiplife.localhost`, including
  Divi's base64 dynamic-content tokens (`tools/fix-divi-dynamic-content.php`).

## Re-importing a fresh database

```bash
set -a; . ./.env; set +a
docker compose exec -T -e MYSQL_PWD="$DB_PASSWORD" db mariadb -u"$DB_USER" "$DB_NAME" < ../fellowshiplife_wp.sql
./wp eval-file /tools/deactivate-live-plugins.php --skip-plugins --skip-themes   # do this first
docker compose exec -T -e MYSQL_PWD="$DB_PASSWORD" db mariadb -u"$DB_USER" "$DB_NAME" \
  -e "UPDATE 6j5o5k_blogs SET domain='fellowshiplife.localhost'; UPDATE 6j5o5k_site SET domain='fellowshiplife.localhost';"
./wp search-replace 'https?://(www\.)?fellowshiplifeinc\.org' 'http://fellowshiplife.localhost' \
  --regex --regex-delimiter='~' --all-tables --skip-columns=guid --skip-plugins --skip-themes
./wp search-replace 'https:\/\/fellowshiplifeinc.org' 'http:\/\/fellowshiplife.localhost' \
  --all-tables --skip-columns=guid --skip-plugins --skip-themes
./wp eval-file /tools/fix-divi-dynamic-content.php 'https?://(www\.)?fellowshiplifeinc\.org' 'http://fellowshiplife.localhost'
./local-safety.sh
rm -rf public_html/wp-content/et-cache/*
```

## Notes for the new-host migration

- Production domain stays `fellowshiplifeinc.org`, so deploy the **original** dump + files —
  no search-replace needed. Restore `wp-config` DB values for the new host.
- Real uploads are ~12 GB (`uploads/sites/*` ≈ 10 GB) — size the hosting plan for that.
- `Divi_Child/header.php` hard-codes the canonical URL to `https://fellowshiplifeinc.org`.
- The same cPanel account also hosts **sieminskitheater.org** (separate WordPress, ~1.1 GB) and
  parked folders for applewood.com / harrogatelifecare.org — decide where those go.
- No mailboxes are hosted on this cPanel account (email is elsewhere). When moving DNS,
  change only web records and leave MX/SPF/DKIM/DMARC alone; coordinate with IT.
