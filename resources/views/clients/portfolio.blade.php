@extends('layouts.app')
@section('title','Clients')
@section('heading','Clients')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Client activity and billing</h4><div class="small-muted">Find a client, inspect monthly transactions, and review its billing statement</div></div>
<div class="alert alert-info"><strong>Scope:</strong> The API has no client-directory endpoint. This report lists client IDs found in transactions for the selected month and loads billing statements for the ten clients on the current page. Clients with no transactions in that month are not included. “Client profit” is the gateway statement’s client commission.</div>
<div class="panel p-3 mb-3"><form method="GET" action="{{ route('clients.index') }}" class="row g-2 align-items-end"><div class="col-sm-5 col-lg-4"><label class="form-label small" for="client-id">Client ID lookup</label><input class="form-control" id="client-id" name="clientId" value="{{ $selectedClientId }}" placeholder="Enter a client ID"></div><div class="col-sm-4 col-lg-3"><label class="form-label small" for="period">Billing period</label><input class="form-control" id="period" type="month" name="period" value="{{ $period }}" required></div><div class="col-sm-auto"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Find client</button></div>@if($selectedClientId)<div class="col-sm-auto"><a class="btn btn-outline-secondary" href="{{ route('clients.index',['period'=>$period]) }}">Clear lookup</a></div>@endif</form></div>
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
@if($report['partial'])<div class="alert alert-warning">The gateway reported {{ number_format($report['totalRecords']) }} transactions; the report scanned up to {{ number_format($report['pageLimit']) }}. Totals and client coverage may be partial for this period.</div>@endif
@if($selectedClientId)
<section class="panel p-3 mb-3" id="client-details"><div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3"><div><h5 class="fw-bold mb-1">Client {{ $selectedClientId }}</h5><div class="small-muted">Monthly details for {{ $period }}</div></div><span class="badge text-bg-primary">Client lookup</span></div>
    @if($statementError)<div class="alert alert-warning">{{ $statementError }}</div>@endif
    @if($clientStatement)
    <div class="row g-3 mb-3">
        @foreach([['Successful transactions',$clientStatement['successfulTransactions']??null,false],['Client profit / commission',$clientStatement['clientCommission']??null,true],['Net payable',$clientStatement['netPayable']??null,true],['Payment status',$clientStatement['paymentStatus']??null,false]] as [$label,$value,$money])
        <div class="col-6 col-xl-3"><div class="metric"><div class="label">{{ $label }}</div><div class="value mt-2">{{ is_null($value)?'—':($money?'TZS '.number_format((float)$value,2):$value) }}</div></div></div>
        @endforeach
    </div>
    <div class="small-muted mb-3">Billing status: <strong>{{ $clientStatement['billingStatus']??'—' }}</strong> · Total transaction fees: <strong>{{ is_numeric($clientStatement['totalTransactionFees']??null)?'TZS '.number_format((float)$clientStatement['totalTransactionFees'],2):'—' }}</strong></div>
    @endif
    @if($transactionsError)<div class="alert alert-warning">{{ $transactionsError }}</div>@else
    <div class="section-title mb-2">Client transactions <span class="small-muted fw-normal">({{ number_format($transactionCount) }} total)</span></div>
    @include('transactions._table',['payments'=>$clientTransactions,'referenceBreakdowns'=>$transactionBreakdowns])
    @if($previousTransactionsUrl || $nextTransactionsUrl)<div class="d-flex justify-content-end gap-2 mt-3">@if($previousTransactionsUrl)<a class="btn btn-outline-secondary btn-sm" href="{{ $previousTransactionsUrl }}">Previous</a>@endif @if($nextTransactionsUrl)<a class="btn btn-outline-primary btn-sm" href="{{ $nextTransactionsUrl }}">Next</a>@endif</div>@endif
    @endif
</section>
@endif
<div class="row g-3 mb-3"><div class="col-sm-4"><div class="metric"><div class="label">Clients found</div><div class="value mt-2">{{ number_format($paginator->total()) }}</div></div></div><div class="col-sm-4"><div class="metric"><div class="label">Transactions scanned</div><div class="value mt-2">{{ number_format($report['recordsRead']) }}</div></div></div><div class="col-sm-4"><div class="metric"><div class="label">Billing period</div><div class="value mt-2">{{ $period }}</div></div></div></div>
<div class="panel p-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Clients and monthly summary</div><span class="small-muted">Transactions {{ $report['fromDate'] ?? '—' }} through {{ $report['toDate'] ?? '—' }} · {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ number_format($paginator->total()) }}</span></div></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Client ID</th><th>Transactions</th><th class="text-end">Principal (TZS)</th><th class="text-end">Gateway fees (TZS)</th><th class="text-end">Client profit / commission (TZS)</th><th class="text-end">Net payable (TZS)</th><th>Billing</th><th>Payment</th></tr></thead><tbody>
@forelse($paginator as $client)
@php($statement=$client['statement'])
@php($paymentStatus=strtoupper((string)($statement['paymentStatus']??'')))
<tr><td><a class="fw-semibold text-decoration-none" href="{{ route('clients.index',['period'=>$period,'clientId'=>$client['clientId']]) }}#client-details">{{ $client['clientId'] }}<i class="bi bi-box-arrow-up-right ms-1 small"></i></a></td><td>{{ number_format($client['transactionCount']) }}<div class="small-muted">{{ number_format($client['successfulTransactions']) }} successful</div></td><td class="text-end">{{ number_format($client['principalAmount'],2) }}</td><td class="text-end">{{ number_format($client['gatewayFees'],2) }}</td><td class="text-end">@if(is_numeric($statement['clientCommission']??null)){{ number_format((float)$statement['clientCommission'],2) }}@else—@endif</td><td class="text-end">@if(is_numeric($statement['netPayable']??null)){{ number_format((float)$statement['netPayable'],2) }}@else—@endif</td><td>@if($statement)<span class="badge text-bg-light border">{{ $statement['billingStatus']??'—' }}</span>@elseif($client['statementError'])<span class="small text-danger">Statement unavailable</span>@else<span class="small-muted">—</span>@endif</td><td>@if($statement)<span class="badge {{ $paymentStatus==='PAID'?'text-bg-success':(in_array($paymentStatus,['PENDING','IN_PAYOUT','BANK_CONFIRMED'])?'text-bg-warning':($paymentStatus==='FAILED'?'text-bg-danger':'text-bg-secondary')) }}">{{ $paymentStatus?:'—' }}</span>@elseif($client['statementError'])<span class="small-muted">Not loaded</span>@else<span class="small-muted">—</span>@endif</td></tr>
@empty<tr><td colspan="8" class="text-center text-muted py-4">No client transactions found for {{ $period }}.</td></tr>@endforelse
</tbody></table></div>
@if($paginator->hasPages())<div class="d-flex justify-content-between align-items-center mt-3"><div class="small-muted">Billing is loaded for the clients on this page only.</div><div class="d-flex gap-2">@if($paginator->previousPageUrl())<a class="btn btn-outline-secondary btn-sm" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif @if($paginator->nextPageUrl())<a class="btn btn-outline-primary btn-sm" href="{{ $paginator->nextPageUrl() }}">Next</a>@endif</div></div>@endif
</div>
@endsection
