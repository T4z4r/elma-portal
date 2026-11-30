# Architecture

## Boundary

This portal is a server rendered Laravel 12 application that administers the existing Craft Silicon GEPG/LUKU API. The gateway remains authoritative for payments, fee calculation, billing state, and payouts. Portal SQL Server tables hold portal users, audit events, and returned payout batch references only.

An optional, separately configured `source_sqlsrv` connection powers a super-admin-only, read-only table browser. It is constrained by an allowlist, uses bound search values, and redacts sensitive fields.

## Request flow

Browser forms post to authenticated Laravel routes with CSRF protection. Controllers validate input and orchestrate `GatewayApiService`; that service adds server side credentials, timeouts, and an operator header for administrative changes. Blade views render normalized API values. `AuditService` records sensitive actions and safe summaries.

## Decisions

- No gateway payment initiation, client CRUD, payout-list API, or gateway database writes are implemented.
- Dashboard figures describe the current returned payments page and show its scope and refresh time.
- Each user performing gateway write actions must have a unique `users.operator_id`; sign-in and read-only access do not require one.
- Portal roles are provisioned outside the web UI until a reviewed user administration workflow is added.
- Settlement evidence is a reference to an approved independent check; the portal does not claim automated bank verification.
- Laravel Bootstrap is served from a CDN in the initial build. Deployments with no public internet should vendor the assets locally.

## Deployment boundary

Laravel writes only to its dedicated portal schema. The SQL scripts referenced in the gateway PDF are operational work for the Elma gateway database and are outside this portal deployment.
