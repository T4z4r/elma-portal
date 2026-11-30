@extends('layouts.app')
@section('title','Billing & commissions')
@section('heading','Billing & commissions')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Billing & commissions</h4><div class="small-muted">Retrieve a client statement, review its transactions, then manage the billing lifecycle</div></div>

<div class="panel p-3 mb-3">
    <form method="GET" action="{{ route('billing.index') }}" class="row g-3 align-items-end">
        <div class="col-md-5"><label class="form-label">Client ID</label><input class="form-control" name="clientId" required value="{{ $clientId }}" placeholder="e.g. CL001"></div>
        <div class="col-md-4"><label class="form-label">Billing period</label><input class="form-control" type="month" name="period" required value="{{ $period }}"></div>
        <input type="hidden" name="step" value="2">
        <div class="col-md-3"><button class="btn btn-primary w-100">Load statement</button></div>
    </form>
</div>

<div class="billing-stepper mb-3" aria-label="Billing workflow steps">
    @foreach(['Select client and period','Review statement','Close or decide'] as $index=>$label)
        @php($stepNumber=$index+1)
        <div class="billing-step {{ $step===$stepNumber?'active':($step>$stepNumber?'complete':'') }}"><span class="billing-step-number">{{ $stepNumber }}</span><span>{{ $label }}</span></div>
    @endforeach
</div>

@if(!auth()->user()->operator_id)<div class="alert alert-warning">Billing lookup is available. Closing or deciding a period requires a unique gateway operator ID on your account.</div>@endif
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif

@if($statement && $step === 2)
    <div class="row g-3 mb-3">
        @foreach([['Client commission',$statement['clientCommission']??null],['Adjustments',$statement['adjustments']??null],['Tax amount',$statement['taxAmount']??null],['Net payable',$statement['netPayable']??null]] as $m)
            <div class="col-6 col-xl-3"><div class="metric"><div class="label">{{ $m[0] }}</div><div class="value mt-2">{{ is_null($m[1])?'Not configured':'TZS '.number_format((float)$m[1],2) }}</div></div></div>
        @endforeach
    </div>
    <div class="panel p-3 mb-3"><div class="section-title mb-3">Statement breakdown · {{ $statement['clientId'] ?? $clientId }}</div>
        <div class="table-responsive"><table class="table"><tbody>
        @foreach(['successfulTransactions'=>'Successful transactions','totalTransactionFees'=>'Total transaction fees','nmbShare'=>'NMB share','craftSettlement'=>'Craft settlement','craftShare'=>'Craft Silicon share','clientCommission'=>'Client commission','adjustments'=>'Adjustments','taxAmount'=>'Tax amount','netPayable'=>'Net payable','taxStatus'=>'Tax status','billingStatus'=>'Billing status','paymentStatus'=>'Payment status'] as $key=>$label)
            <tr><th class="text-muted fw-normal">{{ $label }}</th><td class="text-end fw-semibold">{{ in_array($key,['successfulTransactions','taxStatus','billingStatus','paymentStatus'])?($statement[$key]??'—'):(is_null($statement[$key]??null)?'—':'TZS '.number_format((float)$statement[$key],2)) }}</td></tr>
        @endforeach
        </tbody></table></div>
    </div>

    <div class="panel p-3 mb-3" id="billing-transactions"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Billable transactions · {{ $clientId }}</div><div class="small-muted">{{ number_format($billableTransactionCount) }} fee-bearing transactions shown · {{ number_format($transactionTotal) }} SUCCESS records for {{ $period }}</div></div></div>
        @if($transactionsError)<div class="alert alert-warning mb-0">{{ $transactionsError }}</div>@else
            @include('transactions._table',['payments'=>$transactions,'referenceBreakdowns'=>$transactionBreakdowns])
            @if($previousTransactionsUrl || $nextTransactionsUrl)<div class="d-flex justify-content-end gap-2 mt-3">@if($previousTransactionsUrl)<a class="btn btn-outline-secondary btn-sm" href="{{ $previousTransactionsUrl }}">Previous</a>@endif @if($nextTransactionsUrl)<a class="btn btn-outline-primary btn-sm" href="{{ $nextTransactionsUrl }}">Next</a>@endif</div>@endif
        @endif
    </div>

    <form method="GET" action="{{ route('billing.index') }}" class="d-flex justify-content-end">
        <input type="hidden" name="clientId" value="{{ $clientId }}"><input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="step" value="3">
        <button class="btn btn-primary">Continue to billing actions <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
@elseif($statement && $step === 3)
    <div class="panel p-3 mb-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><div class="section-title">Ready for billing actions</div><div class="small-muted">{{ $clientId }} · {{ $period }} · {{ $statement['billingStatus'] ?? 'Status unavailable' }}</div></div><div class="fw-semibold">Net payable: TZS {{ number_format((float)($statement['netPayable']??0),2) }}</div><form method="GET" action="{{ route('billing.index') }}"><input type="hidden" name="clientId" value="{{ $clientId }}"><input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="step" value="2"><button class="btn btn-outline-secondary btn-sm">Back to statement</button></form></div></div>
    <div class="row g-3">
        <div class="col-lg-6"><div class="panel p-3 h-100"><div class="section-title mb-2">Close billing period</div><p class="small-muted">Only a finished month can be closed. Leave Client ID empty to close every client with activity.</p><p class="small">Scope: <strong>{{ $clientId ?: 'All clients with activity' }}</strong> · {{ $period }} · operator {{ auth()->user()->operator_id ?: 'not configured' }}</p><form method="POST" action="{{ route('billing.close') }}" onsubmit="return confirm('Close {{ $period }} for {{ $clientId ?: 'all clients with activity' }}? The API creates a snapshot.');">@csrf<input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="clientId" value="{{ $clientId }}"><button class="btn btn-primary" {{ $period >= now()->format('Y-m')?'disabled':'' }}>Close period</button></form></div></div>
        <div class="col-lg-6"><div class="panel p-3 h-100"><div class="section-title mb-2">Approve or reject statement</div><p class="small-muted">Approval requires an approved commission tax rule and a different operator from the one who closed the period.</p><p class="small">Decision target: <strong>{{ $clientId }}</strong> · {{ $period }} · operator {{ auth()->user()->operator_id ?: 'not configured' }}</p><form method="POST" action="{{ route('billing.decision') }}" onsubmit="return confirm('Submit the selected billing decision for {{ $clientId }} / {{ $period }}?');">@csrf<input type="hidden" name="clientId" value="{{ $clientId }}"><input type="hidden" name="period" value="{{ $period }}"><div class="d-flex gap-2"><button class="btn btn-success" name="decision" value="APPROVE" {{ ($statement['billingStatus'] ?? '') !== 'CLOSED' ? 'disabled' : '' }}>Approve</button><button class="btn btn-danger" name="decision" value="REJECT">Reject</button></div></form></div></div>
    </div>
@elseif($step === 1)
    <div class="panel p-4 text-center text-muted">Enter a Client ID and period above to begin.</div>
@endif
@endsection

@push('styles')
<style>
    .billing-stepper{display:flex;gap:.65rem;align-items:center;flex-wrap:wrap}
    .billing-step{display:flex;align-items:center;gap:.55rem;padding:.55rem .8rem;border:1px solid #d2d7db;border-radius:.35rem;background:#f0f2f3;color:#68737c;font-size:.82rem;font-weight:600}
    .billing-step-number{width:1.65rem;height:1.65rem;border-radius:50%;display:grid;place-items:center;background:#dfe3e6;color:#5b6670;font-size:.75rem}
    .billing-step.active{background:#fff7eb;border-color:#efb35f;color:#74480b}
    .billing-step.active .billing-step-number,.billing-step.complete .billing-step-number{background:var(--elma-orange);color:#fff}
    .billing-step.complete{color:#53606a}
</style>
@endpush
