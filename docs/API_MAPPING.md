# API Mapping (Craft Silicon GEPG/LUKU API Reference v2.0)

All routes below are relative to the configured gateway API prefix (`/api`). Requests include `X-Client-Id` and `X-Api-Key`. Admin changes in sections 17 and 18 also include `X-Operator-Id` from the authenticated portal account. The supplied PDF does not define a correlation header; responses are inspected for `X-Correlation-ID` / `X-Request-ID` if present.

| Portal function | Method / path | Request | Response and notes |
|---|---|---|---|
| Fee quote | `GET api/v1/charges` | `service=GEPG\|LUKU`, `amount` > 0 with <= 2 decimals | `transactionFee`, `totalPayable`, `distribution`, `tax`, `feeScheduleVersion`; all fee values come from gateway. |
| Billing statement | `GET api/v1/billing` | `clientId`, `period=YYYY-MM` (admin requires clientId) | successful count, fee splits, commission, adjustments, tax, net payable, billing/payment status. |
| Payment search | `GET api/v1/payments` | service, inclusive EAT dates, status, transactionId, page, pageSize (1–200), optional clientId | `payments[]`, `totalRecords`; only SUCCESS contributes to billing. |

The portal's `Download CSV` action exports the selected payment filters using the same endpoint, paging at the documented maximum page size and capping each file at 2,000 rows. CSV text fields are protected against spreadsheet formula execution. The audit log records row count and whether the matching result exceeded the export cap.

The Clients page discovers client IDs from paginated `GET api/v1/payments` results for the selected month, aggregates transaction count, principal, and gateway fees, and fetches `GET api/v1/billing` statements for the ten displayed clients. Each row has a View Details action that opens a separate page with the client's monthly billing statement and paginated transactions. The lookup form also opens that details page directly. It reports `clientCommission` as client profit and preserves gateway `billingStatus` / `paymentStatus`. It cannot list clients with no payment records in the selected month. The scan is capped at 10,000 payment rows and reports when totals are partial.

The separate Reference Charge Schedule page reads portal-owned seed data transcribed from API Reference v2.0, pages 13–14. It is informational only. `GET api/v1/charges` remains the authoritative source for current fee quotes; local reference rows do not configure the gateway.
| Close billing | `POST api/v1/billing/close` | `{period, clientId?}` | only a finished month; omitted clientId closes every client with activity. |
| Decide billing | `POST api/v1/billing/decision` | `{clientId, period, decision: APPROVE\|REJECT}` | operator must differ from closer; approval needs configured commission tax; REJECT reopens. |
| Create payout | `POST api/v1/payouts` | `{period}` | returns batchId, status, beneficiaries / skipped clients; gateway submits once and does not blindly retry. |
| Batch detail | `GET api/v1/payouts/{batchId}` | path batch ID | gateway batch and beneficiary state. No list endpoint is documented. |
| Refresh | `POST api/v1/payouts/{batchId}/refresh` | path batch ID and operator header | performs status inquiry/payment status lookup. |
| Reconcile | `POST api/v1/payouts/{batchId}/reconcile` | path batch ID and operator header | only after independent settlement-account debit verification; completed beneficiaries then become PAID. |

The portal does not receive the NMB payout callback. The gateway owns callback handling. It also does not directly call NMB H2H.

## Error handling

The gateway documents 400 validation, 401 credentials, 403 scope/authorization, 404 missing record, 409 state conflict, 422 missing configuration/business validation, and 500 unexpected error. The portal shows safe messages; it logs status, correlation ID where available, and a bounded gateway message only.
