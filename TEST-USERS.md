# Test Users

These accounts are created by the standalone `TestDataSeeder`. They are intended for local/testing environments only and use sample data with `TEST-` identifiers. The seeder does not send requests to the gateway.

| Account | Email | Portal | Role |
|---|---|---|---|
| Internal portal test user | `test.admin@example.test` | `/login` | Finance administrator |
| Client portal test user | `portal.admin@test-client.example.test` | `/client/login` | Administrator for `TEST-CLIENT-001` |

Both accounts use the password configured in `TEST_DATA_PASSWORD`. If it is unset, the default is `TestPassword123!`. Both accounts require a password change at first sign-in.

## Optional role-based internal users

`TestDataSeeder` creates only the Finance administrator above. It does not create a full set of internal roles. For separate CEO, Finance, and Super Admin accounts, set the matching environment variables below and run `UsersSeeder`:

| Role | Name variable | Email variable | Password variable | Operator ID variable |
|---|---|---|---|---|
| CEO (`ceo_admin`) | `PORTAL_CEO_NAME` | `PORTAL_CEO_EMAIL` | `PORTAL_CEO_PASSWORD` | `PORTAL_CEO_OPERATOR_ID` |
| Finance (`finance_admin`) | `PORTAL_FINANCE_NAME` | `PORTAL_FINANCE_EMAIL` | `PORTAL_FINANCE_PASSWORD` | `PORTAL_FINANCE_OPERATOR_ID` |
| Super Admin (`super_admin`) | `PORTAL_SUPER_ADMIN_NAME` | `PORTAL_SUPER_ADMIN_EMAIL` | `PORTAL_SUPER_ADMIN_PASSWORD` | `PORTAL_SUPER_ADMIN_OPERATOR_ID` |

Each configured account needs a name, valid email, and password of at least 12 characters. The operator ID is optional. New accounts created by `UsersSeeder` must change their password at first sign-in; if an email already exists, its password is left unchanged.

```powershell
php artisan db:seed --class=UsersSeeder
```

The separate initial administrator seeder uses `PORTAL_ADMIN_NAME`, `PORTAL_ADMIN_EMAIL`, `PORTAL_ADMIN_PASSWORD`, and optional `PORTAL_ADMIN_OPERATOR_ID`; it assigns the Super Admin role. See the README for its standalone command.

## Create or refresh test data

Run database migrations, then run the test seeder:

```powershell
php artisan migrate
php artisan db:seed --class=TestDataSeeder
```

Test data seeding is enabled by default in `local` and `testing` environments. For other environments, explicitly set `SEED_TEST_DATA=true` before running the seeder.

## Test transactions

In the internal Transactions page, choose **Seeded test data** as the data source. In the client portal, sign in as the client test user and select **View seeded test transactions**. These samples are local fixtures, not gateway transactions.

## Craft-to-NMB sample invoice

Run the separate Craft seeder to add a clearly marked `CNMB-TEST-...` invoice for the previous month. It does not overwrite an existing invoice for that period, seed gateway transactions, or run as part of the default seeder.

```powershell
php artisan db:seed --class=CraftNmbTestSeeder
```

Like the other test data seeder, this is enabled by default only in `local` and `testing` environments. For other environments, set `SEED_TEST_DATA=true` explicitly before running it.
