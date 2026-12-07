@extends('layouts.app')
@section('title','Billing & commissions')
@section('heading','Billing & commissions')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Billing & commissions</h4><div class="small-muted">Retrieve daily, weekly, monthly, quarterly, or annual client transaction statements. Monthly statements also include gateway billing breakdowns and actions.</div></div>

<section class="panel p-3 p-lg-4 mb-3">
    @if(!auth()->user()->operator_id)<div class="alert alert-warning">Billing lookup is available. Closing or deciding a period requires a unique gateway operator ID on your account.</div>@endif
    @if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
    @if($workflowError)<div class="alert alert-warning">{{ $workflowError }}</div>@endif
    <div class="billing-wizard">
        <nav class="billing-step-menu" aria-label="Billing workflow steps">
            <a href="{{ route('billing.index', array_filter(['clientId'=>$clientId,'periodType'=>$periodType,'period'=>request('period'),'step'=>1])) }}" class="billing-step-link {{ $step===1?'active':($step>1?'complete':'') }}" @if($step===1) aria-current="step" @endif><span class="billing-step-number">1</span><span><strong>Select client</strong><small>Client ID and period</small></span></a>
            @if($clientId && request()->filled('period'))
                <a href="{{ route('billing.index',['clientId'=>$clientId,'periodType'=>$periodType,'period'=>request('period'),'step'=>2]) }}" class="billing-step-link {{ $step===2?'active':($step>2?'complete':'') }}" @if($step===2) aria-current="step" @endif><span class="billing-step-number">2</span><span><strong>Review statement</strong><small>Billing and transactions</small></span></a>
                @if($canProceedToClose)<a href="{{ route('billing.index',['clientId'=>$clientId,'periodType'=>$periodType,'period'=>request('period'),'step'=>3]) }}" class="billing-step-link {{ $step===3?'active':($step>3?'complete':'') }}" @if($step===3) aria-current="step" @endif><span class="billing-step-number">3</span><span><strong>Close period</strong><small>Close monthly billing</small></span></a>@else<span class="billing-step-link disabled" aria-disabled="true"><span class="billing-step-number">3</span><span><strong>Close period</strong><small>Close monthly billing</small></span></span>@endif
                @if($canProceedToDecision)<a href="{{ route('billing.index',['clientId'=>$clientId,'periodType'=>$periodType,'period'=>request('period'),'step'=>4]) }}" class="billing-step-link {{ $step===4?'active':'' }}" @if($step===4) aria-current="step" @endif><span class="billing-step-number">4</span><span><strong>Decide statement</strong><small>Approve or reject</small></span></a>@else<span class="billing-step-link disabled" aria-disabled="true"><span class="billing-step-number">4</span><span><strong>Decide statement</strong><small>Approve or reject</small></span></span>@endif
            @else
                <span class="billing-step-link disabled"><span class="billing-step-number">2</span><span><strong>Review statement</strong><small>Billing and transactions</small></span></span>
                <span class="billing-step-link disabled"><span class="billing-step-number">3</span><span><strong>Close period</strong><small>Close monthly billing</small></span></span>
                <span class="billing-step-link disabled"><span class="billing-step-number">4</span><span><strong>Decide statement</strong><small>Approve or reject</small></span></span>
            @endif
        </nav>

        <div class="billing-step-content">
            @if($step===1)
                <div class="section-title mb-1">Step 1 · Select client and period</div><div class="small-muted mb-3">Choose a client and period type to load its statement.</div>
                <form method="POST" action="{{ route('billing.runs.store') }}" class="row g-3 align-items-end">@csrf
                    <div class="col-md-5"><label class="form-label" for="billing-client-id">Client ID</label><input class="form-control" id="billing-client-id" name="clientId" required value="{{ $clientId }}" placeholder="e.g. CL001"></div>
                    <div class="col-md-3"><label class="form-label" for="billing-period-type">Billing frequency</label><select class="form-select" id="billing-period-type" name="periodType"><option value="daily" @selected($periodType==='daily')>Daily</option><option value="weekly" @selected($periodType==='weekly')>Weekly</option><option value="monthly" @selected($periodType==='monthly')>Monthly</option><option value="quarterly" @selected($periodType==='quarterly')>Quarterly</option><option value="annually" @selected($periodType==='annually')>Annually</option></select></div>
                    <div class="col-md-3"><label class="form-label" for="billing-period">Period</label><input class="form-control" id="billing-period" name="period" type="month" required value="{{ $period }}"><div class="form-text" id="billing-period-help">Monthly statement through today for the current month.</div></div>
                    <input type="hidden" name="step" value="2">
                    <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-plus-circle me-1"></i>Create billing</button></div>
                </form>
            @elseif($statement && $step===2)
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3"><div><div class="section-title">Step 2 · Review statement</div><div class="small-muted">{{ $clientId }} · {{ $periodLabel }}</div></div><span class="badge text-bg-light border">{{ $statement['billingStatus'] ?? 'Status unavailable' }}</span></div>
                @if($periodType === 'monthly' && (int)($statement['successfulTransactions']??0)>0 && (float)($statement['netPayable']??0)>0)
                    <form method="POST" action="{{ route('billing.invoices.generate') }}" class="mb-3">@csrf<input type="hidden" name="clientId" value="{{ $clientId }}"><input type="hidden" name="period" value="{{ $period }}"><button class="btn btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Generate invoice</button></form>
                @endif
                <div class="row g-3 mb-3">
                    @foreach([['Client commission',$statement['clientCommission']??null],['Adjustments',$statement['adjustments']??null],['Tax amount',$statement['taxAmount']??null],['Net payable',$statement['netPayable']??null]] as $m)
                        <div class="col-6 col-xl-3"><div class="metric"><div class="label">{{ $m[0] }}</div><div class="value mt-2">{{ is_null($m[1])?'Not configured':'TZS '.number_format((float)$m[1],2) }}</div></div></div>
                    @endforeach
                </div>
                @if($periodType !== 'monthly')<div class="alert alert-info">{{ $statement['summaryNote'] ?? 'Commission and payable breakdowns are available for monthly statements only.' }}</div>@endif
                <div class="panel p-3 mb-3"><div class="section-title mb-2">{{ $periodType === 'monthly' ? 'Statement breakdown' : 'Transaction summary' }}</div><div class="table-responsive"><table class="table table-sm mb-0"><tbody>
                    @foreach(['successfulTransactions'=>'Successful transactions','totalTransactionFees'=>'Total transaction fees','nmbShare'=>'NMB share','craftSettlement'=>'Craft settlement','craftShare'=>'Craft Silicon share','clientCommission'=>'Client commission','adjustments'=>'Adjustments','taxAmount'=>'Tax amount','netPayable'=>'Net payable','taxStatus'=>'Tax status','billingStatus'=>'Billing status','paymentStatus'=>'Payment status'] as $key=>$label)
                        <tr><th class="text-muted fw-normal">{{ $label }}</th><td class="text-end fw-semibold">{{ in_array($key,['successfulTransactions','taxStatus','billingStatus','paymentStatus'])?($statement[$key]??'—'):(is_null($statement[$key]??null)?'—':'TZS '.number_format((float)$statement[$key],2)) }}</td></tr>
                    @endforeach
                </tbody></table></div></div>
                <div class="panel p-3 mb-3" id="billing-transactions"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Billable transactions</div><div class="small-muted">{{ number_format($billableTransactionCount) }} fee-bearing transactions shown · {{ number_format($transactionTotal) }} SUCCESS records</div></div></div>
                    @if($transactionsError)<div class="alert alert-warning mb-0">{{ $transactionsError }}</div>@else
                        @include('transactions._table',['payments'=>$transactions,'referenceBreakdowns'=>$transactionBreakdowns])
                        @if($previousTransactionsUrl || $nextTransactionsUrl)<div class="d-flex justify-content-end gap-2 mt-3">@if($previousTransactionsUrl)<a class="btn btn-secondary btn-sm" href="{{ $previousTransactionsUrl }}">Previous</a>@endif @if($nextTransactionsUrl)<a class="btn btn-primary btn-sm" href="{{ $nextTransactionsUrl }}">Next</a>@endif</div>@endif
                    @endif
                </div>
                @if($canProceedToClose)
                    <form method="GET" action="{{ route('billing.index') }}" class="d-flex justify-content-end"><input type="hidden" name="clientId" value="{{ $clientId }}"><input type="hidden" name="periodType" value="{{ $periodType }}"><input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="step" value="3"><button class="btn btn-primary">Continue to close period <i class="bi bi-arrow-right ms-1"></i></button></form>
                @else
                    <div class="alert alert-warning mb-0">@if(!$hasPayableActivity)This statement has no successful transactions with a positive payable amount.@elseif(strtoupper((string)($statement['billingStatus']??''))!=='OPEN' && strtoupper((string)($statement['billingStatus']??''))!=='CLOSED')The current billing status does not allow a close action.@elseOnly a finished billing period can proceed to closing.@endif</div>
                @endif
            @elseif($statement && $step===3)
                <div class="section-title mb-1">Step 3 · Close billing period</div><div class="small-muted mb-3">Review the payout amount, then close this monthly statement.</div>
                <div class="close-step-card mb-3">
                    <div class="close-step-summary"><div class="close-step-icon"><i class="bi bi-lock-fill"></i></div><div class="flex-grow-1"><div class="fw-semibold">{{ $clientId }}</div><div class="small-muted">Billing period {{ $period }}</div></div><div class="text-end"><div class="small-muted">Net payable</div><div class="close-step-amount">TZS {{ number_format((float)($statement['netPayable']??0),2) }}</div></div></div>
                    <div class="close-step-footer">@if($canCloseNow)<span class="badge text-bg-warning">Ready to close</span><span class="small-muted">Closing creates the billing snapshot for this client and period.</span>@else<span class="badge text-bg-success">Already closed</span><span class="small-muted">The statement is ready for the decision step.</span>@endif</div>
                </div>
                @if($canCloseNow)
                    <form method="POST" action="{{ route('billing.close') }}" data-confirm="Close {{ $period }} for {{ $clientId }}? The API creates a snapshot.">@csrf<input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="clientId" value="{{ $clientId }}"><button class="btn btn-close-period"><i class="bi bi-lock-fill me-2"></i>Close billing period</button></form>
                @endif
                <div class="billing-step-actions mt-4"><a class="btn btn-secondary btn-sm" href="{{ route('billing.index',['clientId'=>$clientId,'period'=>$period,'step'=>2]) }}"><i class="bi bi-arrow-left me-1"></i>Back to statement</a>@if($canProceedToDecision)<a class="btn btn-primary" href="{{ route('billing.index',['clientId'=>$clientId,'period'=>$period,'step'=>4]) }}">Continue to decision <i class="bi bi-arrow-right ms-1"></i></a>@endif</div>
            @elseif($statement && $step===4)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Step 4 · Approve or reject</div><div class="small-muted">{{ $clientId }} · {{ $period }} · {{ $statement['billingStatus'] ?? 'Status unavailable' }}</div></div><div class="fw-semibold">Net payable: TZS {{ number_format((float)($statement['netPayable']??0),2) }}</div></div>
                <div class="panel p-3"><div class="section-title mb-2">Statement decision</div><p class="small-muted">Approval requires a closed statement, an approved commission tax rule, and a different operator from the one who closed the period.</p><p class="small">Decision target: <strong>{{ $clientId }}</strong> · {{ $period }}</p><form method="POST" action="{{ route('billing.decision') }}" data-confirm="Submit the selected billing decision for {{ $clientId }} / {{ $period }}?">@csrf<input type="hidden" name="clientId" value="{{ $clientId }}"><input type="hidden" name="period" value="{{ $period }}"><div class="d-flex gap-2"><button class="btn btn-success" name="decision" value="APPROVE" {{ ($statement['billingStatus'] ?? '') !== 'CLOSED' ? 'disabled' : '' }}>Approve</button><button class="btn btn-danger" name="decision" value="REJECT">Reject</button></div></form></div>
                <div class="mt-4"><a class="btn btn-secondary btn-sm" href="{{ route('billing.index',['clientId'=>$clientId,'period'=>$period,'step'=>3]) }}"><i class="bi bi-arrow-left me-1"></i>Back to close period</a></div>
            @else
                <div class="section-title mb-1">Statement required</div><div class="small-muted">Load a client statement in Step 1 to continue through the billing workflow.</div>
            @endif
        </div>
    </div>
</section>
@if($step===1)
<section class="panel p-3 p-lg-4 mt-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h2 class="section-title mb-1">Previous billings</h2><div class="small-muted">Saved billing runs across all clients and period types.</div></div><span class="badge text-bg-light border">{{ number_format($billingHistory->total()) }} records</span></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Client</th><th>Frequency</th><th>Period</th><th class="text-end">Successful transactions</th><th class="text-end">Net payable</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($billingHistory as $run)
            <tr><td class="fw-semibold">{{ $run->client_id }}</td><td>{{ ucfirst($run->period_type) }}</td><td>{{ $run->period_label }}</td><td class="text-end">{{ number_format($run->transaction_count) }}</td><td class="text-end">{{ is_null($run->statement['netPayable']??null)?'—':'TZS '.number_format((float)$run->statement['netPayable'],2) }}</td><td><span class="badge text-bg-light border">{{ $run->statement['billingStatus']??'—' }}</span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('billing.index',['clientId'=>$run->client_id,'periodType'=>$run->period_type,'period'=>$run->period_key,'step'=>2]) }}">Open</a></td></tr>
        @empty<tr><td colspan="7" class="text-center text-secondary py-4">No billing runs have been created yet.</td></tr>@endforelse
    </tbody></table></div>
    @if($billingHistory->hasPages())<div class="mt-3">{{ $billingHistory->links() }}</div>@endif
</section>
@endif
@endsection

@push('scripts')
<script>
    const billingType = document.getElementById('billing-period-type');
    const billingPeriod = document.getElementById('billing-period');
    const billingPeriodHelp = document.getElementById('billing-period-help');
    const periodInputs = {
        daily: { type: 'date', value: '{{ now()->toDateString() }}', max: '{{ now()->toDateString() }}', help: 'Select any date up to today.' },
        weekly: { type: 'week', value: '{{ now()->format('o-\\WW') }}', max: '{{ now()->format('o-\\WW') }}', help: 'Select an ISO week; the current week includes transactions through today.' },
        monthly: { type: 'month', value: '{{ now()->format('Y-m') }}', max: '{{ now()->format('Y-m') }}', help: 'Current month includes transactions through today.' },
        quarterly: { type: 'text', placeholder: '2026-Q1', value: '{{ now()->format('Y') }}-Q{{ now()->quarter }}', help: 'Enter a quarter, for example 2026-Q1.' },
        annually: { type: 'number', min: '2000', max: '{{ now()->year }}', value: '{{ now()->year }}', help: 'Enter a year up to {{ now()->year }}.' }
    };
    function updateBillingPeriodInput(resetValue = true) {
        const config = periodInputs[billingType.value];
        billingPeriod.type = config.type;
        if (resetValue) billingPeriod.value = config.value;
        billingPeriod.max = config.max || '';
        billingPeriod.min = config.min || '';
        billingPeriod.placeholder = config.placeholder || '';
        billingPeriodHelp.textContent = config.help;
    }
    billingType?.addEventListener('change', updateBillingPeriodInput);
    updateBillingPeriodInput(false);
</script>
@endpush

@push('styles')
<style>
    .billing-wizard{display:flex;gap:1.5rem;align-items:stretch;min-height:430px}
    .billing-step-menu{flex:0 0 225px;display:flex;flex-direction:column;gap:.5rem;padding-right:1rem;border-right:1px solid #dfe3e6}
    .billing-step-link{display:flex;align-items:center;gap:.65rem;padding:.7rem;border:1px solid transparent;border-radius:.35rem;color:#68737c;text-decoration:none;font-size:.83rem}
    .billing-step-link:not(.disabled):hover{background:#f1f3f4}
    .billing-step-link.active{background:#fff7eb;border-color:#efb35f;color:#74480b}
    .billing-step-link.complete .billing-step-number,.billing-step-link.active .billing-step-number{background:var(--elma-orange);color:#fff}
    .billing-step-link.disabled{opacity:.5;cursor:not-allowed}
    .billing-step-number{width:1.8rem;height:1.8rem;flex:0 0 1.8rem;border-radius:50%;display:grid;place-items:center;background:#e7eaec;color:#5b6670;font-size:.78rem;font-weight:700}
    .billing-step-link strong,.billing-step-link small{display:block}
    .billing-step-link small{font-size:.71rem;color:#77818a;margin-top:.1rem}
    .billing-step-content{flex:1;min-width:0}
    .close-step-card{overflow:hidden;border:1px solid #e0e3e5;border-radius:.45rem;background:#f7f8f9}
    .close-step-summary{display:flex;align-items:center;gap:.9rem;padding:1.1rem 1.2rem}
    .close-step-icon{width:46px;height:46px;flex:0 0 46px;display:grid;place-items:center;border-radius:.45rem;background:#fff0d9;color:#d88a1d;font-size:1.2rem}
    .close-step-amount{font-size:1.25rem;font-weight:700;color:#29323a;white-space:nowrap}
    .close-step-footer{display:flex;align-items:center;gap:.65rem;padding:.7rem 1.2rem;border-top:1px solid #e0e3e5;background:#fff}
    .btn-close-period{background:var(--elma-orange);border-color:var(--elma-orange);color:#33230e;font-weight:650;padding:.65rem 1rem}
    .btn-close-period:hover{background:#f29b2b;border-color:#f29b2b;color:#33230e}
    .billing-step-actions{display:flex;justify-content:space-between;align-items:center;gap:.75rem}
    @media(max-width:767px){.billing-wizard{display:block}.billing-step-menu{flex-direction:row;overflow-x:auto;padding:0 0 .75rem;margin-bottom:1rem;border-right:0;border-bottom:1px solid #dfe3e6}.billing-step-link{flex:1 0 auto;white-space:nowrap}.billing-step-link small{display:none}.close-step-summary{padding:.9rem}.close-step-footer{align-items:flex-start;flex-direction:column}.billing-step-actions{flex-wrap:wrap}}
</style>
@endpush
