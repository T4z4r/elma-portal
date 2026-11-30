# Known limitations

- No client list/create/edit/suspend/delete endpoint is documented. Client view is lookup-only.
- No dashboard aggregate endpoint exists. Dashboard figures use one returned page (up to 200) and disclose that scope; multi-page aggregation is not implemented.
- No payout batch list endpoint exists. The portal remembers returned batch IDs from its own create calls only.
- No bank integration exists. Settlement debit verification is a human control recorded by evidence reference.
- The guide proposes but does not finalize role grants. Confirm `ROLES_AND_PERMISSIONS.md` with the owner before production.
- User management, role administration, password reset email flow, configurable portal settings, and notification integrations remain to be implemented.
- No production gateway credentials or SQL Server connectivity details were supplied; live integration cannot be verified here.
- Detailed audit-log browsing and login password-reset/change screens are not yet implemented, although action auditing and authentication foundations are present.
- Source DB Browser requires its own `SOURCE_DB_*` credentials and SQL Server driver. It is read-only and table-allowlisted; create/update/delete/query-console behavior is intentionally unsupported.
