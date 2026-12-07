# API Mapping (Reference v2.0)

| Portal action | Method | Relative path |
|---|---|---|
| Transaction search | GET | `api/v1/payments` |
| Client monthly billing statement | GET | `api/v1/billing?clientId=...&period=YYYY-MM` |
| Fee quote | GET | `api/v1/charges?service=GEPG\|LUKU&amount=...` |
| Close billing period | POST | `api/v1/billing/close` |
| Approve/reject statement | POST | `api/v1/billing/decision` |
| Create and submit payout batch | POST | `api/v1/payouts` |
| Payout batch details | GET | `api/v1/payouts/{batchId}` |
| Refresh payout status | POST | `api/v1/payouts/{batchId}/refresh` |
| Reconcile payout | POST | `api/v1/payouts/{batchId}/reconcile` |

All management API requests use `X-Client-Id` and `X-Api-Key`. Admin changes also use `X-Operator-Id`. The payout callback is received by the gateway API, not by this portal.

The portal also provides daily, ISO-weekly, quarterly, and annual transaction summaries using `GET api/v1/payments` with inclusive `fromDate`/`toDate` filters. Commission snapshots, invoices, close, and approval/rejection remain monthly because the gateway billing contract accepts `period=YYYY-MM` only.

Payment statuses documented by the reference: `PENDING`, `ACCEPTED`, `SUCCESS`, `FAILED`, `REVERSED`. Only SUCCESS payments earn commission. GEPG reversals reverse commission. Billing status: `OPEN`, `CLOSED`, `APPROVED`. Payment status in billing: `PENDING`, `IN_PAYOUT`, `BANK_CONFIRMED`, `PAID`, `FAILED`, `NOT_PAYABLE`.

Payout batch states documented by the reference: `CREATED`, `SUBMITTED`, `SUBMISSION_UNKNOWN`, `ACKNOWLEDGED`, `REJECTED`, `NOT_RECEIVED`, `COMPLETED`, `PARTIALLY_COMPLETED`, `FAILED`, `RECONCILED`. A payout is PAID only after reconciliation following settlement-account debit verification.
