# Server deployment

## Before uploading

1. Run the frontend build:
   ```powershell
   Set-Location wp-content\themes\vanregen
   npm.cmd ci
   npm.cmd run build
   ```
2. Run `deploy\check-readiness.ps1`.
3. Export the production database. Do not ship the local database config or
   local-only database records.

## Server configuration

1. Copy `wp-config.production.example.php` to `wp-config.php` on the server.
2. Set the variables listed in `.env.example` through the hosting panel or
   process environment. Never upload a populated `.env` file into the public
   document root.
3. Generate fresh WordPress salts and use unique values for every deployment.
4. Set `WP_HOME` and `WP_SITEURL` to the final HTTPS origin.
5. Keep `WP_DEBUG`, `WP_DEBUG_DISPLAY`, and `WP_DEBUG_LOG` disabled in
   production. Keep `DISALLOW_FILE_EDIT` and `WP_FORCE_SSL_ADMIN` enabled.
6. Use the contents of `deploy\.htaccess.production` if the server runs Apache.
   Merge it with any host-specific rules rather than overwriting them blindly.

## Database and media

Run a WordPress search-and-replace after importing the database:

```bash
wp search-replace "http://localhost" "https://www.example.com" --skip-columns=guid --all-tables
wp option update home "https://www.example.com"
wp option update siteurl "https://www.example.com"
wp rewrite flush
wp cache flush
```

Also upload `wp-content/uploads` separately if media is not managed in an
external object store. Confirm hero videos and client/partner logos return
HTTP 200 before launch.

## Launch verification

- WordPress admin login and REST API respond over HTTPS.
- Home, service, Social Impact, Contact, and Quote pages load.
- `wp-content/themes/vanregen/assets/dist/.vite/manifest.json` points to files
  that exist.
- Inquiry emails and Website Inquiries storage both work.
- Permalinks are set to Post name.
- Browser console and network panel contain no 404 assets.
- No `.env`, `wp-config.php`, `.git`, or backup/database dump is web-accessible.
