@extends('layouts.client')
@section('title','Transaction charge calculator')
@section('heading','Transaction charge calculator')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3"><div><h2 class="h5 fw-bold mb-1">Transaction charge calculator</h2><div class="small-muted">Get a live transaction charge quote for GEPG or LUKU.</div></div><a class="btn btn-outline-secondary btn-sm" href="{{ route('client.charges.bands') }}"><i class="bi bi-list-columns-reverse me-1"></i>Reference bands</a></div>

<section class="panel p-3 p-lg-4 mb-3">
    <form method="GET" action="{{ route('client.charges.calculator') }}" class="row g-3 align-items-end">
        <div class="col-md-4"><label class="form-label" for="service">Service</label><select class="form-select" id="service" name="service"><option value="LUKU" @selected($service==='LUKU')>LUKU</option><option value="GEPG" @selected($service==='GEPG')>GEPG</option></select></div>
        <div class="col-md-5"><label class="form-label" for="amount">Transaction amount (TZS)</label><input class="form-control" id="amount" type="number" min=".01" step=".01" name="amount" value="{{ $amount }}" required></div>
        <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-calculator me-1"></i>Calculate charge</button></div>
    </form>
</section>

@if($error)<div class="alert alert-warning">{{ $error }}</div>@endif
@if($quote)
    <div class="row g-3">
        @foreach([['Transaction amount',$quote['amount']],['Transaction charge',$quote['transactionFee']],['Total payable',$quote['totalPayable']]] as [$label,$value])
            <div class="col-md-4"><div class="metric"><div class="metric-label">{{ $label }}</div><div class="metric-value">{{ is_null($value)?'—':'TZS '.number_format((float)$value,2) }}</div></div></div>
        @endforeach
    </div>
    <div class="row g-3 mt-0">
        @foreach([['Craft fee received',$quote['craftReceived']],['Client fee received',$quote['clientReceived']]] as [$label,$value])
            <div class="col-md-6"><div class="metric"><div class="metric-label">{{ $label }}</div><div class="metric-value">{{ is_null($value)?'—':'TZS '.number_format((float)$value,2) }}</div></div></div>
        @endforeach
    </div>
    <div class="small-muted mt-3">Live transaction quote. Share values: {{ $quote['shareSource'] }}@if(is_null($quote['craftReceived']) || is_null($quote['clientReceived'])) · A share breakdown is unavailable for this amount.@endif</div>
@endif
@endsection
