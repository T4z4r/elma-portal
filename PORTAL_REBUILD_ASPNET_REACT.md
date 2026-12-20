# AI Build Specification: Recreate the ELMA GEPG/LUKU Portal with ASP.NET Core and React

## Mission

Build a complete replacement for this repository's GEPG/LUKU management portal using **ASP.NET Core Web API** for the server and **React with TypeScript** for the browser application. The result must match the existing portal's features, workflows, roles, business rules, visual structure, and user-visible behavior. Treat this repository as the product specification, not merely as inspiration.

Before implementation, inspect the current repository, including `README.md`, `API-MAPPING.md`, `docs/`, `routes/web.php`, `app/Http/Controllers/`, `app/Models/`, `app/Services/`, `app/Support/`, `app/Http/Middleware/`, `resources/views/`, `database/migrations/`, and `config/`. Do not silently omit a route or screen. If source behavior conflicts with this document, investigate the controller, view, and API mapping and preserve the current behavior unless it is clearly a defect; document any deliberate change.

Implement the actual application. Do not stop at scaffolding, mockups, a feature checklist, or a static prototype. Keep backend and frontend runnable, connect every screen to real API endpoints, include database migrations and seed/config guidance, and finish with a concise feature-to-source mapping and any genuine gaps.

## Target architecture

- **Server:** ASP.NET Core Web API on the current supported .NET LTS release, C#, Entity Framework Core, and a relational database (PostgreSQL or SQL Server preferred). Use migrations and explicit service/repository boundaries. Keep the external Craft Silicon gateway API separate from portal persistence.
- **Client:** React + TypeScript, a modern bundler (Vite is suitable), React Router, an accessible component library or a consistent Bootstrap-like design system, and a typed API client. Keep server credentials out of browser code.
- **Authentication:** Secure cookie sessions or same-site secure HTTP-only cookies with CSRF protection. Use separate admin and client identity types/authorization policies. Do not store bearer tokens or passwords in local storage.
- **Runtime configuration:** environment variables or secret manager for gateway credentials, SMTP, database, session signing, allowed origins, and source SQL Server settings. Never commit secrets.
- **API conventions:** JSON, explicit DTOs, validation, consistent error responses, pagination, cancellation, and structured logging. Do not serialize EF entities directly.
- **Auditing:** central audit service records actor, action, target, outcome, summary, correlation ID, IP, user agent, and timestamp for security-sensitive and financial write operations.

## Product and gateway model

The gateway is authoritative for payment transactions, fee quotes, billing statements, billing close/decisions, and payout processing. The portal stores local identities, audit events, submitted client invoices and their attachments, invoice branding, system settings, payment-test fixtures/operations/presets, locally remembered payout batch references, and any explicitly local references needed by the current implementation. Do not invent a second ledger or mark gateway payments paid based on a local assumption.

Implement the gateway client from `docs/API_MAPPING.md` and `API-MAPPING.md`:

| Capability | Gateway request |
|---|---|
| Payment search | `GET api/v1/payments` |
| Monthly client statement | `GET api/v1/billing?clientId=...&period=YYYY-MM` |
| Fee quote | `GET api/v1/charges?service=GEPG\|LUKU&amount=...` |
| Close billing period | `POST api/v1/billing/close` |
| Approve/reject statement | `POST api/v1/billing/decision` |
| Create payout | `POST api/v1/payouts` |
| Get/refresh/reconcile payout | `GET api/v1/payouts/{batchId}`, `POST api/v1/payouts/{batchId}/refresh`, `POST api/v1/payouts/{batchId}/reconcile` |

All management calls use `X-Client-Id` and `X-Api-Key`. Admin writes also use `X-Operator-Id`. Keep these headers server-side. Follow the configured base URL, API prefix, timeout, connection timeout, and TLS verification settings. Do not accept arbitrary gateway URLs or paths from users. Use bounded timeouts, safe retries only for idempotent operations, correlation IDs, and clear timeout/unknown-outcome handling.

Business states to preserve:

- Payment: `PENDING`, `ACCEPTED`, `SUCCESS`, `FAILED`, `REVERSED`.
- Only `SUCCESS` payments earn commission; GEPG reversals reverse commission.
- Billing: `OPEN`, `CLOSED`, `APPROVED`.
- Billing payment: `PENDING`, `IN_PAYOUT`, `BANK_CONFIRMED`, `PAID`, `FAILED`, `NOT_PAYABLE`.
- Payout batch: `CREATED`, `SUBMITTED`, `SUBMISSION_UNKNOWN`, `ACKNOWLEDGED`, `REJECTED`, `NOT_RECEIVED`, `COMPLETED`, `PARTIALLY_COMPLETED`, `FAILED`, `RECONCILED`.
- A payout is `PAID` only after reconciliation following independently verified settlement-account debit. Preserve evidence reference capture and make the user acknowledge the human verification step.
- Daily, ISO weekly, quarterly, and annual transaction summaries use payment search with inclusive `fromDate`/`toDate`; billing, commission snapshots, invoices, close, and decisions remain monthly (`YYYY-MM`).

## Identity, roles, and security

There are two independent login areas: internal admin at `/login` and client portal at `/client/login`. An unauthenticated `/client/*` request must redirect to client login, never admin login. A successful client login must land on the client dashboard unless a valid client-area intended URL was requested. Admin intended destinations must not cross identity areas.

### Internal roles

Use current permission behavior from `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/EnsurePortalAdmin.php`, `EnsureSuperAdmin.php`, and `docs/ROLES_AND_PERMISSIONS.md` as source of truth:

- `super_admin`: all portal permissions and protected user/settings administration.
- `operations_admin` and `ceo_admin`: portal access, transactions, database browser, clients and client-user management, billing view, payouts view, charges view, payment testing, billing close/decision, payment-test send/presets (as assigned by current permission map).
- `finance_admin`: portal access, transactions, client viewing, billing, payouts, charges, billing decision, payout management.
- Enforce permissions on every server endpoint; hiding a React button is not authorization.
- Preserve active/inactive status and the optional unique operator ID. Gateway write requests requiring an operator ID must fail clearly when it is absent; read-only portal access can still work.
- Internal accounts are provisioned by trusted administrators/seed process; no public admin registration.

### Client roles

- Every client user is scoped to one `client_id`.
- `admin` can manage only users with the same `client_id`: list, create, edit, activate/deactivate, reset password; preserve the rule that at least one active client administrator remains.
- `member` can access client data allowed by the portal, but cannot manage users.
- Client transaction and billing requests always derive `client_id` from the authenticated identity, never trust a browser-supplied client ID.
- Internal admins with `clients.manage` can add contacts, enable portal login as member/admin, edit contacts, reset a client user's password, and delete a client user. Deletion must be confirmed in UI, scoped to client ID, audited, and retain dependent submitted invoices with the submitter reference cleared as current DB behavior specifies.
- Login requires active and login-enabled client account. First-use/admin-reset temporary passwords require a change at next sign-in. Forgot-password should email a time-limited one-use reset link and return a generic response that does not disclose whether the account exists. Rate-limit login/reset endpoints.
- Hash passwords using a modern adaptive algorithm; enforce at least 12 characters and confirmation for creation/reset/change.
- Regenerate session IDs after login and password changes; invalidate sessions on logout. Add CSRF protection, secure cookie flags, lockout/rate limiting, validation, and non-enumerating auth errors.

## Complete feature and screen inventory

Recreate all areas below with React routes and corresponding secured ASP.NET endpoints. Use responsive layouts for desktop/tablet/mobile, meaningful loading/empty/error states, keyboard-accessible dialogs/forms/tables, and consistent navigation.

### Shared application shell

- Separate internal and client layouts/nav menus, identity display, logout, page title, success/error alerts, loading indicators, confirmation dialogs, pagination, and form validation.
- Internal layout is the established Bootstrap-like ELMA admin interface with compact data tables, filters, cards, date/period controls, and branded orange/charcoal identity.
- Client layout is a separate portal shell and client login/reset pages use the ELMA logo and photographic login scene if present in `public/`.
- Preserve exact labels and visible state descriptions where source views provide them. Keep monetary amounts/currencies and dates formatted consistently with current views.

### Public/auth pages

- Admin login, logout, required password change, profile edit.
- Client login, logout, forgot-password request, emailed reset link form, forced temporary-password change.
- Generic errors for invalid credentials and reset lookup; don't leak account existence.

### Internal dashboard

- Summary cards/metrics, selected period/filter, refresh timestamp, and explicit statement of aggregation scope. Current limitations mean this is based on one page (up to 200) of transactions; do not imply a complete aggregate if the gateway lacks an aggregate endpoint.

### Transactions

- Search/list, service/status/client/date filters, daily/weekly/monthly/quarterly/annual period selection, pagination, export, and seeded test-data source toggle where available.
- Support clear indication of partial scans; scan cap is 10,000 records for reports and the result must visibly say when partial.
- Keep `SUCCESS`/reversal commission rules. Preserve current table fields, sorting, and filtering from `resources/views/transactions/` and controller logic.

### Clients and client portfolio

- Client portfolio list derives client IDs from transactions in selected period because gateway has no client-directory endpoint; clients with no transaction in range may not appear. Provide search/period/filter and page navigation as source does.
- Client detail includes client ID lookup, monthly statement, transaction details, commission and billing/payment status.
- Fetch statements only for visible page clients (current cap: ten clients/page) and present gateway errors/partial data accurately.
- Client contact/user management: add contact; enable login with temporary password and member/admin choice; edit contact/email/phone/title/active; reset temporary password; delete with confirmation. Internal access requires `clients.manage`.

### Billing and invoices

- Billing listing and period selection, create billing run, close period, decision (approve/reject), invoice generation and detail.
- Invoice register: list/search/filter client and Craft-to-NMB invoices; download PDF; edit and delete only as permitted by current roles/route policies.
- Shared invoice view by unguessable token with throttling.
- Client submitted invoice portal: list/create/edit/delete own client invoices, show details, upload/download attachments, status and internal review. Scope every request to authenticated client ID. Validate file size/type, store outside public web root, authorize downloads, and safely remove replaced/deleted files.
- Internal client invoice review: list, detail, attachment, update status; require billing-view permission and audit transitions.
- Craft-to-NMB invoices: list, create, show, and PDF invoice matching current screens.
- Branding settings: logo/assets and invoice fields, recipient name, email, phone, address, tagline/footer and any fields in migrations/views. Validate upload and sanitize display.
- Preserve invoice numbering, amount-in-words and PDF layout behavior found in existing helpers/views.

### Charges

- Gateway fee calculator/lookup for GEPG and LUKU service and amount.
- Reference fee schedule/bands screen seeded from API Reference v2.0, including bracket rows and the matching admin/client displays.

### Payouts

- Create payout batch, show local remembered batch IDs, lookup details, refresh status, reconcile with required evidence reference and user confirmation of separately verified settlement debit.
- Display every batch state, unknown submission outcome, errors and correlation reference. Never automatically retry a potentially accepted create request or mark paid without gateway reconciliation.

### Payment test console

- Render the fixed operation catalog from `PaymentTestController`, `PaymentTestApiService`, and source config. Inputs must correspond to known operations, never arbitrary URLs/paths.
- Support read/look-up vs state-changing operations, identify state changes before submission, require permission and throttle writes, log operation outcomes, and preserve saved variable presets where role permits.
- Keep test transactions segregated and visibly labeled; seeded fixtures use `TEST-` identifiers and must not call the live gateway.

### Database browser

- Super-admin-only, read-only browser for the explicitly configured source SQL Server table allowlist. Bounded paging and text search; redact credentials, account numbers, payload and binary fields. No SQL editor and no data mutations. Use a dedicated read-only DB principal.

### Admin users and system settings

- Super-admin user list/create/edit/password reset; roles, active status, operator ID, and password-change-required behavior.
- System settings: gateway config values and source database settings currently editable in the portal. Protect secrets from being re-rendered or logged; consider masked write-only secret fields. Enforce current super-admin policies and audit writes.

## Suggested relational data model

Use source migrations as the detailed schema authority and translate all fields, uniqueness rules, indexes, nullability, and foreign-key delete behavior. At minimum account for:

- `AdminUsers`: name, normalized unique email, password hash, role, operator ID nullable unique, active, password-change-required, timestamps.
- `ClientUsers`: client ID, name, email (unique per client), contact fields, active, login-enabled, client role, password hash, password-change-required, optional created-by admin, timestamps. Existing app also prevents a duplicate login-enabled email globally.
- `AuditLogs`: actor references where available, operator ID, action, target type/ID, success, summary, correlation ID, IP/user agent, timestamps.
- `PayoutBatchReferences`: unique batch ID, period, creator, latest status/correlation/refresh time.
- `SystemSettings`: key/value or equivalent structured encrypted settings.
- `BillingRuns`, `BillingInvoices`, `CraftNmbInvoices`, `InvoiceBrandingSettings`, `ClientSubmittedInvoices`, `ReferenceChargeBrackets`, `PaymentTestOperations`, `PaymentTestPresets`, `TestTransactions`, and all related fields/indexes from migrations.
- ASP.NET Identity tables may be used for admins, but client identities must remain a separate user/guard domain and authorization scope.
- Password reset tokens must be broker/identity-managed with expiration and one-time use. Never persist raw reset tokens.

Read the actual migration files before implementing schema details. Do not copy Laravel internals blindly; preserve user-visible constraints and behavior.

## API design requirements

Create versioned REST endpoints (for example `/api/v1/admin/...` and `/api/v1/client/...`) covering every screen and mutation. Provide server-side search, date/period validation, pagination and safe export. Apply authorization policies and client scope on every request. Gateway-backed endpoints should return typed domain results and a correlation ID; map gateway failures to useful non-sensitive problem responses. Use idempotency keys or equivalent operation tracking for financial writes where possible.

At a minimum include endpoints for auth/session, password change/reset, dashboard, payments/export, clients/detail, statements, billing runs/decisions/invoices, submitted invoice CRUD/attachments/review, charges/schedule, payouts, payment-test operations/presets, admin users, client users, settings, and source DB browser.

## Visual and interaction parity

- Inspect every existing Blade view and relevant CSS/JS before designing the React equivalent; reproduce the existing information hierarchy, navigation, controls, table columns, labels, badges, confirmation behavior, and branded login pages.
- Reuse available assets under `public/` such as `elma-logo.svg` and login imagery. Preserve aspect ratio and responsive behavior.
- Forms must preserve server validation feedback and old values where safe. Buttons with irreversible/financial consequences need explicit confirmation. Disable repeat submissions while a request is pending.
- Tables should support responsive overflow, visible empty states, and paginated result totals. Filters should survive pagination and be reflected in shareable query parameters where source does this.
- Provide accessible labels, focus states, headings, keyboard navigation and screen-reader text. Do not use color alone for status.

## Security, privacy, and operational requirements

- Enforce authentication, permission, active status, tenant scope, CSRF, and input validation server-side.
- Encrypt secrets at rest where stored, mask secrets in UI, exclude secrets/passwords/reset tokens from logs and audit summaries.
- Restrict file uploads and downloads, prevent path traversal, and verify invoice ownership on each request.
- Use rate limits for login, password reset, exports, payment-test mutations and costly gateway requests.
- Use allowlisted table/column names and parameterized queries in source DB browser. Only allow preconfigured select-only operations.
- Keep audit history append-only from application features and log both success and failure of financial/security actions.
- Include health/readiness endpoints, structured logs, correlation IDs, safe production error responses, and deployment documentation.
- Never fake a successful gateway action when upstream outcome is unknown. Show `SUBMISSION_UNKNOWN` and provide a safe lookup/recovery path.

## Completion criteria

The rebuild is complete only when:

1. Every current route/screen and user workflow has a React page and a working API implementation, or is explicitly documented as impossible due to missing external API capability.
2. Admin and client identities remain separate; client data access is tenant-scoped; role policy is enforced at API level.
3. Gateway calls use configured server-side credentials and preserve statuses, commission logic, financial confirmations, timeouts, and unknown outcomes.
4. Client user CRUD, admin reset, forgot-password email, password-change enforcement, invoice uploads/review, payouts/reconciliation, payment-test console, database browser, branding and settings work end-to-end.
5. UI matches current visual structure and behavior across desktop and mobile, including empty/loading/error/partial states.
6. Migrations and seed/deployment instructions create a usable app without copying production secrets or making unintended gateway writes.
7. Add automated tests for authorization and tenant boundaries, auth flows, gateway contract mapping, billing/payout state rules, file access, and core UI workflows. Run the test/build commands and report their actual results; do not claim coverage that was not executed.
8. Deliver a parity checklist linking each current Laravel controller/view/migration to the ASP.NET/React replacement and list any genuine deviations.

## Reference files to inspect

- Product overview and constraints: `README.md`, `API-MAPPING.md`, `docs/ARCHITECTURE.md`, `docs/API_MAPPING.md`, `docs/ROLES_AND_PERMISSIONS.md`, `docs/FINANCIAL_WORKFLOWS.md`, `docs/KNOWN_LIMITATIONS.md`, `docs/DEPLOYMENT.md`, `docs/OPERATIONS_RUNBOOK.md`.
- Route inventory: `routes/web.php`.
- Business behavior: `app/Http/Controllers/`, `app/Services/`, `app/Support/`, `app/Models/`, `app/Http/Middleware/`, `app/Providers/AppServiceProvider.php`.
- Persistence: every file in `database/migrations/`, plus seeders.
- UI parity: every file in `resources/views/` and relevant assets under `public/`.
- Gateway config and source DB allowlist: `config/gateway.php`, `config/source_database.php`, `config/auth.php`.

