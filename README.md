# GEPG / LUKU Management Portal

An administrator-only Laravel application for the Craft Silicon GEPG/LUKU management API. The gateway remains authoritative for transactions, fee calculation, billing, and payouts. This portal uses Blade and Bootstrap 5 and stores only portal users, audit records, and locally remembered payout batch references.

## Requirements

- PHP 8.2 or newer and Composer
- Laravel 11 or 12 (this project targets either)
- MySQL for the portal's own users, audit, and payout-reference data (SQLite is available for local development)
- Optional SQL Server source database access requires Microsoft ODBC plus PHP `sqlsrv` / `pdo_sqlsrv` drivers
- Craft Silicon gateway admin client ID and API key, configured server-side

## Install

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Set the portal's database connection and gateway configuration in `.env`. Never commit `.env` or expose the gateway API key in browser code. The portal database defaults to MySQL in `.env.example`; for local development you can instead use SQLite with `DB_CONNECTION=sqlite` and `DB_DATABASE=database/database.sqlite`.

Provision the first super-admin by setting `PORTAL_ADMIN_NAME`, `PORTAL_ADMIN_EMAIL`, and `PORTAL_ADMIN_PASSWORD` (12+ characters) through your secret store, then run `php artisan db:seed --class="Database\\Seeders\\AdminUserSeeder" --force`. `PORTAL_ADMIN_OPERATOR_ID` is optional for login and read-only portal access. Gateway write actions require an operator ID because the API contract requires `X-Operator-Id`; assign a unique one to enable those actions. The password is hashed. Remove the temporary password from the environment after seeding. The seeder will not update an existing email or operator mapping. There is no public registration route. User and role management screens are not part of this initial implementation.

Client portal access is provisioned by an internal administrator from **Clients → Client users**. Add a contact, then enable login and choose whether the first account is a client administrator or member. Client administrators can add, edit, deactivate, and reset passwords for users tied to their own client ID. Client accounts sign in at `/client/login`; client transaction queries always use the authenticated account's client ID.

For local demonstrations, run `php artisan migrate` first to create the local test-transaction and client-authentication tables, then run the isolated fixture seeder with `php artisan db:seed --class=TestDataSeeder`. It creates records using `TEST-` identifiers and does not call the gateway. On the Transactions page, choose **Seeded test data** in the Data source filter to view and export those local fixtures. It is enabled by default only in local/testing environments; outside those environments, set `SEED_TEST_DATA=true` explicitly. Set `TEST_DATA_PASSWORD` before running to choose the test account password (minimum 12 characters); the default is `TestPassword123!`. The seeded admin login is `test.admin@example.test`; the seeded client admin login is `portal.admin@test-client.example.test`. Both require a password change at first sign-in and use the configured test password. The seeder can be run repeatedly to refresh the same fixtures.

## Configuration

See `.env.example`. SQL Server is used only by the optional source database browser; the portal's own database uses MySQL by default or SQLite for local development. Install Microsoft ODBC and PHP `sqlsrv` / `pdo_sqlsrv` only on machines that need the SQL Server source browser. Follow [the SQL Server setup guide](docs/DEPLOYMENT.md#sql-server-prerequisites-on-a-new-pc). Gateway configuration uses `GATEWAY_BASE_URL`, `GATEWAY_API_PREFIX`, `GATEWAY_ADMIN_CLIENT_ID`, `GATEWAY_ADMIN_API_KEY`, `GATEWAY_TIMEOUT`, `GATEWAY_CONNECT_TIMEOUT`, and `GATEWAY_VERIFY_SSL`. A portal account can sign in without an `operator_id`; each user performing gateway write actions must have a unique one.

The Postman collection's payment initiation and callback operations are available as individual forms in Payment Operations. They call the configured `GATEWAY_BASE_URL`; configure `GATEWAY_PAYOUT_CALLBACK_TOKEN` if the gateway requires a token for payout callback requests. Payment and callback operations can initiate transactions or change gateway records. The forms use fixed collection endpoints and do not accept arbitrary URLs or paths.

## Features

- Admin sign in, throttled login attempts, session regeneration, and logout
- Separate client sign in with client-scoped transactions, monthly billing, and client-admin user management
- GEPG/LUKU payment search, client billing lookup, gateway fee quotes
- Clients page with lookup, transaction details, client commission, and billing/payment status
- Separate PDF-reference fee schedule page, seeded from API Reference v2.0
- Monthly billing close and decision, with role checks and audit events
- Payout creation, batch lookup/refresh/reconciliation, local batch references, and settlement evidence reference
- Dashboard page summary with explicit current-page scope and refresh time
- Super-admin read-only source SQL Server browser for the configured table allowlist

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [API mapping](docs/API_MAPPING.md)
- [Roles and permissions](docs/ROLES_AND_PERMISSIONS.md)
- [Financial workflows](docs/FINANCIAL_WORKFLOWS.md)
- [Deployment](docs/DEPLOYMENT.md)
- [Operations runbook](docs/OPERATIONS_RUNBOOK.md)
- [Known limitations](docs/KNOWN_LIMITATIONS.md)

## Important limitations

There is no documented gateway client directory, payout batch list, or dashboard aggregate endpoint. The Clients page derives report IDs from payment records in the selected period, so clients with no transactions in that period are not listed; billing statements are fetched for the ten clients on the visible page. The View Details action and client ID lookup open a separate page with monthly statement and transaction details. Transaction scanning is capped at 10,000 records per report and visibly marked partial above that. The payout screen remembers batch IDs the portal receives; dashboard figures cover one page of up to 200 transactions. The portal never treats a submitted payout as paid. A human must independently verify the settlement debit before reconciliation.

## Source database browser

The super-admin-only Database Browser uses a separate SQL Server connection configured with `SOURCE_DB_*` environment values. Configure a dedicated read-only SQL account with SELECT permissions only. The browser is limited to the tables listed in `config/source_database.php`, supports bounded paging and text search, and redacts credential-like, account, payload, and binary fields. It has no SQL editor or data modification operations. Source database credentials are not configured in this repository; add them through the deployment secret store.
