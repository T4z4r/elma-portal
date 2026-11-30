# Deployment

1. Use PHP 8.2+, Composer, and MySQL for the portal database (SQLite is suitable for local development). SQL Server is used only for the optional source database browser.
2. On machines that use the source database browser, install Microsoft ODBC Driver 18 and the Microsoft `sqlsrv` and `pdo_sqlsrv` extensions. These are machine-level prerequisites and are not installed by `composer install`.
3. Verify the exact PHP runtime used by both the command line and web server. Install driver builds matching PHP version, x64/x86 architecture, thread safety, and compiler build; enable both extensions in each runtime's active `php.ini`, then restart the web server/PHP process. Check `php -m` for `pdo_sqlsrv` and `sqlsrv` on source-browser hosts.
4. Install project dependencies with `composer install --no-dev --optimize-autoloader`.
5. Copy `.env.example` to `.env`, generate `APP_KEY`, configure production `APP_URL`, `APP_DEBUG=false`, the primary MySQL `DB_*` values, and gateway credentials from a secrets manager. The optional source database browser uses its own `SOURCE_DB_*` variables and `source_sqlsrv` connection. Keep passwords only in the local `.env` or secret manager; `.env` is ignored by Git.
6. Set web server document root to `public/`. Enable HTTPS and secure HTTP-only cookies. Restrict the portal database account to the dedicated portal schema and the optional source account to SELECT-only access.
7. Run `php artisan migrate --force` during the deployment window. Do not execute gateway Elma SQL scripts from this portal.
8. To provision the first super admin, temporarily supply `PORTAL_ADMIN_NAME`, `PORTAL_ADMIN_EMAIL`, and `PORTAL_ADMIN_PASSWORD` (12+ characters) through the deployment secret store, then run `php artisan db:seed --class=Database\\Seeders\\AdminUserSeeder --force`. `PORTAL_ADMIN_OPERATOR_ID` is optional for sign-in and read-only access. The seeder hashes the password and sets the account active with the `super_admin` role. It never updates an existing email/operator mapping. Assign each operator a unique gateway operator ID before enabling gateway write actions. Remove the temporary password from the environment immediately after seeding. Do not enable public registration. Verify login in a private network.
9. Configure log rotation, backups, restore checks, and alerting. No queue or scheduled job is required by this initial implementation.
10. Run `php artisan gateway:check` with approved UAT credentials before enabling operational use.

Rollback the application release and restore the portal database backup if a migration fails. Review migrations carefully; gateway data is not part of this database.

## SQL Server prerequisites on a new PC

Only machines that use the optional SQL Server source database browser need Microsoft ODBC and PHP's SQL Server extensions. Installing Composer dependencies alone does not provide native PHP drivers. Use Microsoft's current [Windows installation guide](https://learn.microsoft.com/en-us/sql/connect/php/windows-install?view=sql-server-ver17) or [Linux/macOS installation guide](https://learn.microsoft.com/en-us/sql/connect/php/installation-tutorial-linux-mac?view=sql-server-ver17) and select driver packages matching the PHP runtime on that machine. Microsoft documents that PHP CLI and the web server can load different `php.ini` files, so verify both runtimes and restart long-running PHP processes after enabling extensions.

For the portal database, copy `.env.example` to `.env` and set the MySQL `DB_*` values, or set `DB_CONNECTION=sqlite` for local development; then run `php artisan migrate --force` for a deployed environment. Only when using the separate database browser, confirm `php -m` lists `pdo_sqlsrv` and `sqlsrv` and configure `SOURCE_DB_HOST`, `SOURCE_DB_PORT`, `SOURCE_DB_DATABASE`, `SOURCE_DB_USERNAME`, and `SOURCE_DB_PASSWORD` with a SELECT-only SQL Server login.
