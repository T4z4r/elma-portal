@extends('layouts.app')
@section('title','Transactions')
@section('heading','Transactions')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Transactions</h4><div class="small-muted">Search GEPG and LUKU payment records · Date filters use inclusive EAT (UTC+03:00) days</div></div>
@if(($filters['source']??'gateway')==='test')<div class="alert alert-info"><strong>Seeded test transactions.</strong> These local sample records are for interface testing only and were not sent to or received from the gateway.</div>@endif
<div class="panel p-3 mb-3">
<form method="GET" class="row g-2 align-items-end">
<div class="col-md-2"><label class="form-label small">Data source</label><select class="form-select" name="source"><option value="gateway" @selected(($filters['source']??'gateway')==='gateway')>Gateway</option><option value="test" @selected(($filters['source']??'gateway')==='test')>Seeded test data</option></select></div>
<div class="col-md-2"><label class="form-label small">Service</label><select class="form-select" name="service"><option>ALL</option><option @selected(($filters['service']??'')==='GEPG')>GEPG</option><option @selected(($filters['service']??'')==='LUKU')>LUKU</option></select></div>
<div class="col-md-2"><label class="form-label small">Status</label><select class="form-select" name="status">@foreach(['ALL','SUCCESS','FAILED','PENDING','ACCEPTED','REVERSED'] as $s)<option @selected(($filters['status']??'')===$s)>{{ $s }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label small">Client ID</label><input class="form-control" name="clientId" value="{{ $filters['clientId']??'' }}"></div>
<div class="col-md-2"><label class="form-label small">From date</label><input class="form-control" type="date" name="fromDate" value="{{ $filters['fromDate']??'' }}"></div>
<div class="col-md-2"><label class="form-label small">To date</label><input class="form-control" type="date" name="toDate" value="{{ $filters['toDate']??'' }}"></div>
<div class="col-md-2"><label class="form-label small">Page size</label><select class="form-select" name="pageSize">@foreach([20,50,100,200] as $n)<option value="{{ $n }}" @selected(($filters['pageSize']??50)==$n)>{{ $n }}</option>@endforeach</select></div>
<div class="col-md-5"><label class="form-label small">Exact transaction ID</label><input class="form-control" name="transactionId" value="{{ $filters['transactionId']??'' }}"></div>
<div class="col-md-2"><label class="form-label small">Page</label><input class="form-control" type="number" min="1" name="page" value="{{ $filters['page']??1 }}"></div>
<div class="col-md-5 d-flex gap-2"><button class="btn btn-primary">Search</button><a class="btn btn-outline-secondary" href="{{ route('transactions.index') }}">Reset</a></div>
</form></div>
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
@if($statisticsError)<div class="alert alert-warning">{{ $statisticsError }}</div>@endif
@if($statistics['partial'])<div class="alert alert-warning">Statistics include {{ number_format($statistics['recordsRead']) }} of {{ number_format($statistics['totalRecords']) }} matching transactions because the summary scan reached its limit.</div>@endif
<div class="small-muted mb-2">Statistics use {{ number_format($statistics['successfulRecords']) }} successful transactions out of {{ number_format($statistics['recordsRead']) }} scanned.</div>
<div class="row g-3 mb-3">
    @foreach([['Total Amount',$statistics['totalAmount']],['NMB Amount',$statistics['nmbAmount']],['Clients Amount',$statistics['clientAmount']],['Craft Amount',$statistics['craftAmount']]] as [$label,$amount])
    <div class="col-12 col-sm-6 col-xl-3">
        <article class="transaction-stat-card" style="--stat-color:{{ ['#2784c7','#168f73','#d58b25','#b7791f'][$loop->index] }}">
            <div class="transaction-stat-top"><span class="transaction-stat-label">{{ $label }}</span><span class="transaction-stat-icon"><i class="bi {{ ['bi-cash-stack','bi-bank','bi-people','bi-building'][$loop->index] }}"></i></span></div>
            <div class="transaction-stat-value"><span class="transaction-stat-currency">TZS</span>{{ number_format((float)$amount,2) }}</div>
            <div class="transaction-stat-caption">Based on successful transactions</div>
        </article>
    </div>
    @endforeach
</div>
<div class="panel p-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Payment records</div><span class="small-muted">{{ number_format($totalRecords) }} total matching records</span></div><a class="btn btn-outline-primary btn-sm" href="{{ route('transactions.export', $filters) }}"><i class="bi bi-download me-1"></i>Download CSV</a></div>@include('transactions._table',['payments'=>$payments,'referenceBreakdowns'=>$referenceBreakdowns])</div>
<div class="d-flex justify-content-between align-items-center mt-3"><span class="small-muted">Page {{ $filters['page'] }} of {{ max(1, (int) ceil($totalRecords / $filters['pageSize'])) }}</span><div class="d-flex gap-2">@if($previousUrl)<a class="btn btn-outline-primary btn-sm" href="{{ $previousUrl }}">Previous</a>@endif @if($nextUrl)<a class="btn btn-outline-primary btn-sm" href="{{ $nextUrl }}">Next</a>@endif</div></div>
@endsection

@push('styles')
<style>
    .transaction-stat-card{height:100%;min-height:142px;padding:18px 20px;background:#fff;border:1px solid #e2e7eb;border-radius:10px;box-shadow:0 3px 12px rgba(24,39,55,.055);position:relative;overflow:hidden}
    .transaction-stat-card:before{content:"";position:absolute;inset:0 auto 0 0;width:4px;background:var(--stat-color)}
    .transaction-stat-top{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .transaction-stat-label{font-size:.76rem;font-weight:700;color:#66727d;text-transform:uppercase;letter-spacing:.055em}
    .transaction-stat-icon{width:40px;height:40px;flex:0 0 40px;display:grid;place-items:center;border-radius:10px;background:color-mix(in srgb,var(--stat-color) 11%,white);color:var(--stat-color);font-size:1.05rem}
    .transaction-stat-value{display:flex;align-items:baseline;gap:8px;margin-top:13px;color:#1e2933;font-size:clamp(1.45rem,2.1vw,1.9rem);font-weight:750;line-height:1.15;letter-spacing:-.04em;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
    .transaction-stat-currency{color:#75818b;font-size:.72rem;font-weight:700;letter-spacing:.04em}
    .transaction-stat-caption{margin-top:7px;color:#89939b;font-size:.72rem}
    @media(max-width:575px){.transaction-stat-card{min-height:128px;padding:15px}.transaction-stat-icon{width:34px;height:34px;flex-basis:34px}.transaction-stat-value{font-size:1.35rem}}
</style>
@endpush
