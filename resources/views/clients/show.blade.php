@extends('layouts.app')
@section('title','Client lookup')
@section('heading','Client lookup')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Client lookup</h4><div class="small-muted">Look up a client using the documented billing API</div></div>
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>The supplied API specification does not include a client-list or client-maintenance endpoint. This page provides a client ID lookup and monthly commission statement only.</div>
<div class="panel p-3 mb-3"><form method="GET" class="row g-3 align-items-end"><div class="col-md-5"><label class="form-label">Client ID</label><input class="form-control" name="clientId" value="{{ $clientId }}" required></div><div class="col-md-4"><label class="form-label">Period</label><input class="form-control" type="month" name="period" value="{{ $period }}" required></div><div class="col-md-3"><button class="btn btn-primary w-100">Lookup client</button></div></form></div>
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
@if($statement)<div class="panel p-3"><h5 class="fw-semibold">{{ $statement['clientId'] ?? $clientId }}</h5><div class="small-muted mb-3">Statement for {{ $statement['period'] ?? $period }}</div><div class="row g-3">@foreach(['successfulTransactions'=>'Successful transactions','totalTransactionFees'=>'Transaction fees','clientCommission'=>'Client commission','netPayable'=>'Net payable','billingStatus'=>'Billing status','paymentStatus'=>'Payment status'] as $key=>$label)<div class="col-md-4"><div class="metric"><div class="label">{{ $label }}</div><div class="value mt-2">{{ is_null($statement[$key]??null)?'—':(is_numeric($statement[$key])?'TZS '.number_format((float)$statement[$key],2):$statement[$key]) }}</div></div></div>@endforeach</div></div>@endif
@endsection
