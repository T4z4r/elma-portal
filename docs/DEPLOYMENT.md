# Deployment

1. Use PHP 8.2+ (PHP 8.4 is supported by Laravel 12), Composer, and SQL Server 2016 SP1+ for the portal database.
2. Install Microsoft `sqlsrv` and `pdo_sqlsrv` extensions for the deployed PHP build.
3. Install project dependencies with `composer install --no-dev --optimize-autoloader`.
4. Copy `.env.example` to `.env`, generate `APP_KEY`, configure production `APP_URL`, `APP_DEBUG=false`, SQL Server access, and gateway credentials from a secrets manager.
5. Set web server document root to `public/`. Enable HTTPS and secure HTTP-only cookies. Restrict the SQL account to the dedicated portal schema.
6. Run `php artisan migrate --force` during the deployment window. Do not execute gateway Elma SQL scripts from this portal.
7. To provision the first super admin, temporarily supply `PORTAL_ADMIN_NAME`, `PORTAL_ADMIN_EMAIL`, and `PORTAL_ADMIN_PASSWORD` (12+ characters) through the deployment secret store, then run `php artisan db:seed --class=Database\\Seeders\\AdminUserSeeder --force`. `PORTAL_ADMIN_OPERATOR_ID` is optional for sign-in and read-only access. The seeder hashes the password and sets the account active with the `super_admin` role. It never updates an existing email/operator mapping. Assign each operator a unique gateway operator ID before enabling gateway write actions. Remove the temporary password from the environment immediately after seeding. Do not enable public registration. Verify login in a private network.
8. Configure log rotation, backups, restore checks, and alerting. No queue or scheduled job is required by this initial implementation.
9. Run `php artisan gateway:check` with approved UAT credentials before enabling operational use.

Rollback the application release and restore the portal database backup if a migration fails. Review migrations carefully; gateway data is not part of this database.
