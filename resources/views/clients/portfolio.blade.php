@extends('layouts.app')
@section('title','Clients')
@section('heading','Clients')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Client activity and billing</h4><div class="small-muted">Find a client, inspect monthly transactions, and review its billing statement</div></div>
<div class="panel p-3 mb-3"><form method="GET" action="{{ route('clients.index') }}" class="row g-2 align-items-end"><div class="col-sm-5 col-lg-4"><label class="form-label small" for="client-id">Client ID lookup</label><input class="form-control" id="client-id" name="clientId" placeholder="Enter a client ID"></div><div class="col-sm-4 col-lg-3"><label class="form-label small" for="period">Billing period</label><input class="form-control" id="period" type="month" name="period" value="{{ $period }}" required></div><div class="col-sm-auto"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Open details</button></div></form></div>
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
@if($report['partial'])<div class="alert alert-warning">The gateway reported {{ number_format($report['totalRecords']) }} transactions; the report scanned up to {{ number_format($report['pageLimit']) }}. Totals and client coverage may be partial for this period.</div>@endif
<div class="row g-3 mb-3">
    @foreach([['Clients found',number_format($paginator->total()),'bi-people','#2784c7'],['Transactions scanned',number_format($report['recordsRead']),'bi-arrow-left-right','#168f73'],['Billing period',$period,'bi-calendar3','#d58b25']] as [$label,$value,$icon,$color])
    <div class="col-12 col-sm-6 col-xl-4"><article class="client-stat-card" style="--stat-color:{{ $color }}"><div class="client-stat-top"><span class="client-stat-label">{{ $label }}</span><span class="client-stat-icon"><i class="bi {{ $icon }}"></i></span></div><div class="client-stat-value">{{ $value }}</div><div class="client-stat-caption">{{ $label==='Transactions scanned'?'For this billing period':($label==='Clients found'?'With activity in this period':'Selected reporting period') }}</div></article></div>
    @endforeach
</div>
<div class="panel p-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Clients and monthly summary</div><span class="small-muted">Transactions {{ $report['fromDate'] ?? '—' }} through {{ $report['toDate'] ?? '—' }} · {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ number_format($paginator->total()) }}</span></div></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0 transaction-table"><thead><tr><th>Client ID</th><th class="text-end">Total transactions</th><th class="text-end">Successful</th><th class="text-end">Pending</th><th class="text-end">SUCCESS principal (TZS)</th><th class="text-end">Gateway fees (TZS)</th><th class="text-end">NMB 60% (TZS)</th><th class="text-end">Craft settlement 40% (TZS)</th><th class="text-end">Craft 20% (TZS)</th><th class="text-end">Client 80% (TZS)</th><th class="text-end">Client profit / commission (TZS)</th><th class="text-end">Net payable (TZS)</th><th>Billing</th><th>Payment</th><th>Action</th></tr></thead><tbody>
@forelse($paginator as $client)
@php($statement=$client['statement'])
@php($paymentStatus=strtoupper((string)($statement['paymentStatus']??'')))
<tr><td class="fw-semibold">{{ $client['clientId'] }}</td><td class="text-end">{{ number_format($client['transactionCount']) }}</td><td class="text-end">{{ number_format($client['successfulTransactions']) }}</td><td class="text-end">{{ number_format($client['pendingTransactions']) }}</td><td class="text-end">{{ number_format($client['principalAmount'],2) }}</td><td class="text-end">{{ number_format($client['gatewayFees'],2) }}</td><td class="text-end">{{ number_format($client['nmbShare'],2) }}</td><td class="text-end">{{ number_format($client['craftSettlement'],2) }}</td><td class="text-end">{{ number_format($client['craftShare'],2) }}</td><td class="text-end">{{ number_format($client['clientShare'],2) }}</td><td class="text-end">@if(is_numeric($statement['clientCommission']??null)){{ number_format((float)$statement['clientCommission'],2) }}@else—@endif</td><td class="text-end">@if(is_numeric($statement['netPayable']??null)){{ number_format((float)$statement['netPayable'],2) }}@else—@endif</td><td>@if($statement)<span class="badge text-bg-light border">{{ $statement['billingStatus']??'—' }}</span>@elseif($client['statementError'])<span class="small text-danger">Statement unavailable</span>@else<span class="small-muted">—</span>@endif</td><td>@if($statement)<span class="badge {{ $paymentStatus==='PAID'?'text-bg-success':(in_array($paymentStatus,['PENDING','IN_PAYOUT','BANK_CONFIRMED'])?'text-bg-warning':($paymentStatus==='FAILED'?'text-bg-danger':'text-bg-secondary')) }}">{{ $paymentStatus?:'—' }}</span>@elseif($client['statementError'])<span class="small-muted">Not loaded</span>@else<span class="small-muted">—</span>@endif</td><td><a class="btn btn-outline-primary btn-sm" href="{{ route('clients.show',['clientId'=>$client['clientId'],'period'=>$period]) }}"><i class="bi bi-eye me-1"></i>View details</a></td></tr>
@empty<tr><td colspan="15" class="text-center text-muted py-4">No client transactions found for {{ $period }}.</td></tr>@endforelse
</tbody></table></div>
@if($paginator->hasPages())<div class="d-flex justify-content-end gap-2 mt-3">@if($paginator->previousPageUrl())<a class="btn btn-outline-secondary btn-sm" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif @if($paginator->nextPageUrl())<a class="btn btn-outline-primary btn-sm" href="{{ $paginator->nextPageUrl() }}">Next</a>@endif</div>@endif
</div>
@endsection
@push('styles')
<style>
    .client-stat-card{height:100%;min-height:142px;padding:18px 20px;background:#fff;border:1px solid #e2e7eb;border-radius:10px;box-shadow:0 3px 12px rgba(24,39,55,.055);position:relative;overflow:hidden}
    .client-stat-card:before{content:"";position:absolute;inset:0 auto 0 0;width:4px;background:var(--stat-color)}
    .client-stat-top{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .client-stat-label{font-size:.76rem;font-weight:700;color:#66727d;text-transform:uppercase;letter-spacing:.055em}
    .client-stat-icon{width:40px;height:40px;flex:0 0 40px;display:grid;place-items:center;border-radius:10px;background:color-mix(in srgb,var(--stat-color) 11%,white);color:var(--stat-color);font-size:1.05rem}
    .client-stat-value{margin-top:13px;color:#1e2933;font-size:clamp(1.45rem,2.1vw,1.9rem);font-weight:750;line-height:1.15;letter-spacing:-.04em;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
    .client-stat-caption{margin-top:7px;color:#89939b;font-size:.72rem}
    @media(max-width:575px){.client-stat-card{min-height:128px;padding:15px}.client-stat-icon{width:34px;height:34px;flex-basis:34px}.client-stat-value{font-size:1.35rem}}
</style>
@endpush
