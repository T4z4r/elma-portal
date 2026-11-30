# GEPG / LUKU Management Portal

An administrator-only Laravel application for the Craft Silicon GEPG/LUKU management API. The gateway remains authoritative for transactions, fee calculation, billing, and payouts. This portal uses Blade and Bootstrap 5 and stores only portal users, audit records, and locally remembered payout batch references.

## Requirements

- PHP 8.2 or newer and Composer
- Laravel 11 or 12 (this project targets either)
- SQL Server 2016 SP1+ and PHP `sqlsrv` / `pdo_sqlsrv` drivers in production
- Craft Silicon gateway admin client ID and API key, configured server-side

## Install

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Set the database connection and gateway configuration in `.env`. Never commit `.env` or expose the gateway API key in browser code. For initial local setup you can use SQLite by setting `DB_CONNECTION=sqlite` and `DB_DATABASE=storage/database.sqlite`; Laravel creates the database file on first connection.

Provision the first super-admin by setting `PORTAL_ADMIN_NAME`, `PORTAL_ADMIN_EMAIL`, and `PORTAL_ADMIN_PASSWORD` (12+ characters) through your secret store, then run `php artisan db:seed --class="Database\\Seeders\\AdminUserSeeder" --force`. `PORTAL_ADMIN_OPERATOR_ID` is optional for login and read-only portal access. Gateway write actions require an operator ID because the API contract requires `X-Operator-Id`; assign a unique one to enable those actions. The password is hashed. Remove the temporary password from the environment after seeding. The seeder will not update an existing email or operator mapping. There is no public registration route. User and role management screens are not part of this initial implementation.

## Configuration

See `.env.example`. Gateway configuration uses `GATEWAY_BASE_URL`, `GATEWAY_API_PREFIX`, `GATEWAY_ADMIN_CLIENT_ID`, `GATEWAY_ADMIN_API_KEY`, `GATEWAY_TIMEOUT`, `GATEWAY_CONNECT_TIMEOUT`, and `GATEWAY_VERIFY_SSL`. A portal account can sign in without an `operator_id`; each user performing gateway write actions must have a unique one.

The Postman collection's payment initiation and callback simulations are available in a separate super-admin UAT console. Enable it only in a non-production Laravel environment with `GATEWAY_PAYMENT_TESTS_ENABLED=true` and a dedicated `GATEWAY_TEST_BASE_URL` whose host differs from `GATEWAY_BASE_URL`. `GATEWAY_TEST_CALLBACK_TOKEN` is optional and is sent only to the payout callback endpoint. GEPG/LUKU requests use the `CustomerID` in the request body as the collection specifies. The test console never accepts an arbitrary URL or API path. Payment and callback operations can create or update records on the configured UAT gateway; use unique test references and confirm gateway state before retrying an uncertain payment.

## Features

- Admin sign in, throttled login attempts, session regeneration, and logout
- GEPG/LUKU payment search, client billing lookup, gateway fee quotes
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

There is no documented gateway client directory, payout batch list, or dashboard aggregate endpoint. The client screen performs lookup only; the payout screen remembers batch IDs the portal receives; the dashboard figures cover one page of up to 200 transactions. The portal never treats a submitted payout as paid. A human must independently verify the settlement debit before reconciliation.

## Source database browser

The super-admin-only Database Browser uses a separate SQL Server connection configured with `SOURCE_DB_*` environment values. Configure a dedicated read-only SQL account with SELECT permissions only. The browser is limited to the tables listed in `config/source_database.php`, supports bounded paging and text search, and redacts credential-like, account, payload, and binary fields. It has no SQL editor or data modification operations. Source database credentials are not configured in this repository; add them through the deployment secret store.
