# Timeweb Shared deployment

Upload the contents of this directory into the domain document root (usually public_html). Keep the private/ directory; its .htaccess denies HTTP access. PHP 8.1+ and MySQL/MariaDB are required, with PDO MySQL enabled. The API does not require the mbstring extension.

1. Create an empty MySQL database and user in the Timeweb control panel.
2. Upload all files and folders from this directory into public_html.
3. Open https://YOUR-DOMAIN/install.php and enter DB credentials, a unique admin password (20+ chars), and optional Telegram credentials.
4. When installation reports success, DELETE install.php using the file manager/FTP.
5. Back up the database first. For an existing installation, import `security-migration.sql` into the same database before uploading the updated `api/index.php`. The migration creates the rate-limit table if missing and adds consent version/timestamp columns to `leads` without changing existing rows.
6. Test /api/prices, submit a test lead, then sign in at /admin. Test /admin/prices and /admin/leads.
7. Keep a database backup. Never publish catalog-seed.json or private/config.php. The factory catalog contains supplier prices.

The static Next.js export is uploaded alongside these files. The API rewrite in .htaccess maps /api/* to api/index.php. Do not enable public directory listing.

Important: This is the backend installer/API. The Next.js app must be built with static export and its App Router API route files removed from the export build; see the root README deployment section for the exact build workflow. Do not take the site live until the shared-hosting build and smoke tests pass.

Consent evidence: the API stores the consent text version and UTC acceptance time with each new lead. The installer uses `timeweb-shared-v1`; when changing the consent wording in `src/components/lead-form.tsx`, update the version in the existing `private/config.php` as part of the same release. Existing rows remain with NULL consent metadata and are not retroactively marked as consented.
