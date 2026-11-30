# Financial workflows

## Billing

Billing figures are read from `GET api/v1/billing`. Only gateway SUCCESS payments earn commission. Close uses `POST api/v1/billing/close` for a finished month; an omitted client ID closes every client with activity, and the confirmation describes that scope. Approval/rejection uses the exact documented `{clientId, period, decision}` body. An approval is sent only for CLOSED statements. A distinct operator must approve; the gateway remains the final authority for the closer identity and commission tax configuration. Reject reopens the month.

## Fees

The quote screen calls `GET api/v1/charges`; it does not duplicate the fee schedule or commission split in local code. Tax status and amounts are presented as returned by the gateway.

The separate Reference Charge Schedule page is populated by `ReferenceChargeBracketSeeder` from the fee bands printed in `GEPG_LUKU_API_Reference.pdf` v2.0, pages 13–14, effective 1 November 2026. It is a historical/reference display only; do not use it to calculate customer charges or treat it as current gateway configuration.

## Payouts

Creation calls `POST api/v1/payouts` once. An ambiguous exception is shown as an unknown outcome and must be investigated before another attempt. Returned batch IDs are stored locally as references; the gateway owns all financial state. Refresh uses the documented endpoint. Before reconciliation, an authorized operator must independently verify the settlement debit and provide an evidence reference. Reconciliation is not automated bank verification.

## Status

Submission does not mean paid. The gateway's `RECONCILED` status is the signal after the approved reconciliation process. The portal does not infer payment from an HTTP success.
