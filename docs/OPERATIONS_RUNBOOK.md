# Operations runbook

- **Gateway authentication failure:** check the secret manager, configured admin client ID, and key rotation state; never paste credentials into tickets or logs.
- **Billing 409:** refresh the statement and inspect gateway billing status. Do not assume a close can be undone.
- **Billing 422:** check tax configuration with the gateway owner. An unconfigured commission tax blocks approval.
- **Payout timeout / unknown result:** do not resubmit. Search for the batch using a known batch ID and request a status refresh; escalate to finance/gateway operations if no batch ID was returned.
- **Payout reconciliation:** match gateway completion with independently verified settlement-account debit; record a controlled evidence reference before reconciliation.
- **Payout 422:** check H2H settings with gateway operations; the portal does not store or expose H2H secrets.
- **Support:** share the portal action, time, batch/period reference, and gateway correlation ID if available. Do not share API keys, bank secrets, or raw customer payloads.
