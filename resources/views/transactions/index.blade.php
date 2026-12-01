@extends('layouts.app')
@section('title','Transactions')
@section('heading','Transactions')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Transactions</h4><div class="small-muted">Search GEPG and LUKU payment records · Date filters use inclusive EAT (UTC+03:00) days</div></div>
<div class="panel p-3 mb-3">
<form method="GET" class="row g-2 align-items-end">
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
    <div class="col-6 col-xl-3"><article class="dash-stat" style="--stat-color:{{ ['#2784c7','#168f73','#d58b25','#b7791f'][$loop->index] }}"><div class="d-flex justify-content-between align-items-start gap-2"><div class="min-w-0"><div class="dash-stat-label">{{ $label }} (TZS)</div><div class="dash-stat-value">{{ number_format((float)$amount,2) }}</div></div><div class="dash-stat-icon"><i class="bi {{ ['bi-cash-stack','bi-bank','bi-people','bi-building'][$loop->index] }}"></i></div></div></article></div>
    @endforeach
</div>
<div class="panel p-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Payment records</div><span class="small-muted">{{ number_format($totalRecords) }} total matching records</span></div><a class="btn btn-outline-primary btn-sm" href="{{ route('transactions.export', $filters) }}"><i class="bi bi-download me-1"></i>Download CSV</a></div>@include('transactions._table',['payments'=>$payments,'referenceBreakdowns'=>$referenceBreakdowns])</div>
<div class="d-flex justify-content-between align-items-center mt-3"><span class="small-muted">Page {{ $filters['page'] }} of {{ max(1, (int) ceil($totalRecords / $filters['pageSize'])) }}</span><div class="d-flex gap-2">@if($previousUrl)<a class="btn btn-outline-primary btn-sm" href="{{ $previousUrl }}">Previous</a>@endif @if($nextUrl)<a class="btn btn-outline-primary btn-sm" href="{{ $nextUrl }}">Next</a>@endif</div></div>
@endsection
