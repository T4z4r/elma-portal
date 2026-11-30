# Roles and permissions

The API guide calls its baseline proposed and says the owner must approve it. The portal therefore uses conservative role grants; confirm this matrix before production.

| Capability | Super admin | Operations admin | Finance admin |
|---|---:|---:|---:|
| View dashboard, payments, charges, billing | Yes | Yes | Yes |
| Close finished billing period | Yes | Yes | No |
| Approve / reject closed billing | Yes, if not closer | Yes, if not closer | Yes, if not closer |
| Create, refresh, reconcile payout | Yes | No | Yes |
| Manage portal users/settings | Not yet implemented | No | No |
| Verify settlement evidence | Yes | No | Yes |

Accounts are provisioned by the initial-admin seeder or directly by an authorized operator until user-management screens are implemented. An operator ID is optional for sign-in and read-only access; users performing gateway write actions need a unique 1–50 character ID. `is_admin`, `is_active`, and role are not mass-assignable through web requests.
