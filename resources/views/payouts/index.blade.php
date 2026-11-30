@extends('layouts.app')
@section('title','NMB payouts')
@section('heading','NMB payouts')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">NMB commission payouts</h4><div class="small-muted">Create, inspect, refresh and reconcile payout batches</div></div>
@if(!auth()->user()->operator_id)<div class="alert alert-warning">Batch lookup is available. Creating, refreshing, or reconciling a batch requires a unique gateway operator ID on your account.</div>@endif
<div class="panel p-3 mb-3"><div class="section-title mb-2">Check clients for payout</div><form method="GET" action="{{ route('payouts.index') }}" class="row g-2 align-items-end"><div class="col-sm-5 col-lg-4"><label class="form-label" for="payout-period">Payout month</label><input class="form-control" type="month" id="payout-period" name="period" value="{{ $period }}" required></div><div class="col-sm-auto"><button class="btn btn-outline-primary" name="check" value="1"><i class="bi bi-search me-1"></i>Check eligible clients</button></div></form></div>
@if($eligibilityError)<div class="alert alert-danger">{{ $eligibilityError }}</div>@endif
@if($eligibilityChecked && !$eligibilityError)
    @if($partial)<div class="alert alert-warning">The transaction scan reached its limit. The eligible client list may be incomplete.</div>@endif
    @if($statementErrors)<div class="alert alert-warning">Billing statements could not be checked for {{ number_format($statementErrors) }} of {{ number_format($scannedClients) }} transaction clients.</div>@endif
    <div class="panel p-3 mb-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Clients awaiting payout · {{ $period }}</div><div class="small-muted">{{ number_format(count($eligibleClients)) }} approved clients with a positive amount to pay</div></div></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Client ID</th><th class="text-end">Successful transactions</th><th class="text-end">Client commission (TZS)</th><th class="text-end">Net payable (TZS)</th><th>Billing status</th><th>Payment status</th></tr></thead><tbody>
        @forelse($eligibleClients as $client)<tr><td class="fw-semibold">{{ $client['clientId'] }}</td><td class="text-end">{{ number_format((int)$client['successfulTransactions']) }}</td><td class="text-end">{{ number_format((float)$client['clientCommission'],2) }}</td><td class="text-end">{{ number_format((float)$client['netPayable'],2) }}</td><td><span class="badge text-bg-light border">{{ $client['billingStatus'] }}</span></td><td><span class="badge {{ $client['paymentStatus']==='FAILED'?'text-bg-danger':'text-bg-warning' }}">{{ $client['paymentStatus'] }}</span></td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-4">No approved unpaid clients with a positive payout were found for {{ $period }}.</td></tr>@endforelse
        </tbody></table></div>
    </div>
@endif
<div class="row g-3 mb-3">
<div class="col-lg-6"><div class="panel p-3 h-100"><div class="section-title mb-2">Create payout batch</div><p class="small-muted">Creates a batch for approved, unpaid clients in the selected month and submits it to NMB once. Clients without payout accounts may be skipped.</p><form method="POST" action="{{ route('payouts.create') }}" onsubmit="return confirm('This submits a payout batch to NMB for the selected period. Continue only after confirming the billing period is approved.');">@csrf<div class="input-group"><input class="form-control" value="{{ $period }}" readonly aria-label="Selected payout month"><input type="hidden" name="period" value="{{ $period }}"><button class="btn btn-primary">Create & submit</button></div><div class="form-check mt-3"><input class="form-check-input" type="checkbox" id="payout-confirmation" name="confirmation" value="1" required><label class="form-check-label small" for="payout-confirmation">I confirm the selected period and understand this request submits a financial batch.</label></div></form></div></div>
<div class="col-lg-6"><div class="panel p-3 h-100"><div class="section-title mb-2">Find payout batch</div><p class="small-muted">The API reference provides lookup by batch ID, but does not define a batch-list endpoint.</p><form method="GET" class="input-group"><input class="form-control" name="batchId" value="{{ $batchId }}" placeholder="e.g. CS26113000001" required><button class="btn btn-outline-primary">Lookup</button></form>@if($knownBatches->isNotEmpty())<div class="mt-3 small-muted">Locally remembered references</div><div class="list-group list-group-flush">@foreach($knownBatches as $known)<a class="list-group-item list-group-item-action px-0" href="{{ route('payouts.index',['batchId'=>$known->batch_id]) }}"><span class="fw-semibold">{{ $known->batch_id }}</span> · {{ $known->period }} · {{ $known->last_status ?? 'Status not refreshed' }}</a>@endforeach</div>@endif</div></div>
</div>
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
@if($batch)
<div class="panel p-3">
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><div><div class="section-title">Batch {{ $batch['batchId'] ?? $batchId }}</div><div class="small-muted">Review status and beneficiaries returned by the gateway</div></div><span class="badge text-bg-primary fs-6">{{ $batch['status'] ?? 'Status not returned' }}</span></div>
<pre class="bg-light rounded p-3 small text-wrap">{{ json_encode($batch, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre>
<div class="d-flex flex-wrap gap-2">
<form method="POST" action="{{ route('payouts.refresh',$batchId) }}" onsubmit="return confirm('Check current batch status with NMB?');">@csrf<button class="btn btn-outline-primary">Refresh from NMB</button></form>
<form method="POST" action="{{ route('payouts.reconcile',$batchId) }}" onsubmit="return confirm('Confirm that the settlement-account debit has been independently checked and reconcile this batch?');">@csrf<input type="hidden" name="settlement_checked" value="1"><label for="evidence-reference" class="form-label small mt-3">Settlement evidence reference</label><input class="form-control mb-2" id="evidence-reference" name="evidence_reference" maxlength="150" required placeholder="Bank statement / approval reference"><button class="btn btn-success">Reconcile after settlement check</button></form>
</div>
<div class="alert alert-warning small mt-3 mb-0">Do not reconcile until the settlement-account debit has been independently checked. A batch marked SUBMITTED is not yet paid. Only reconciliation marks completed beneficiaries PAID.</div>
</div>
@endif
@endsection
