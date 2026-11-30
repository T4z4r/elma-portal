@extends('layouts.app')
@section('title','Billing & commissions')
@section('heading','Billing & commissions')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">Billing & commissions</h4><div class="small-muted">Retrieve a client's monthly statement and manage the billing lifecycle</div></div>
<div class="panel p-3 mb-3"><form method="GET" class="row g-3 align-items-end"><div class="col-md-5"><label class="form-label">Client ID</label><input class="form-control" name="clientId" required value="{{ $clientId }}" placeholder="e.g. CL001"></div><div class="col-md-4"><label class="form-label">Billing period</label><input class="form-control" type="month" name="period" required value="{{ $period }}"></div><div class="col-md-3"><button class="btn btn-primary w-100">Load statement</button></div></form></div>
@if(!auth()->user()->operator_id)<div class="alert alert-warning">Billing lookup is available. Closing or deciding a period requires a unique gateway operator ID on your account.</div>@endif
@if($error)<div class="alert alert-danger">{{ $error }}</div>@endif
@if($statement)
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
</tbody></table></div></div>
<div class="row g-3">
<div class="col-lg-6"><div class="panel p-3 h-100"><div class="section-title mb-2">Close billing period</div><p class="small-muted">Only a finished month can be closed. Leave Client ID empty to close every client with activity.</p><p class="small">Scope: <strong>{{ $clientId ?: 'All clients with activity' }}</strong> · {{ $period }} · operator {{ auth()->user()->operator_id ?: 'not configured' }}</p><form method="POST" action="{{ route('billing.close') }}" onsubmit="return confirm('Close {{ $period }} for {{ $clientId ?: 'all clients with activity' }}? The API creates a snapshot.');">@csrf<input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="clientId" value="{{ $clientId }}"><button class="btn btn-outline-primary" {{ $period >= now()->format('Y-m')?'disabled':'' }}>Close period</button></form></div></div>
<div class="col-lg-6"><div class="panel p-3 h-100"><div class="section-title mb-2">Approve or reject statement</div><p class="small-muted">Approval requires an approved commission tax rule and a different operator from the one who closed the period.</p><p class="small">Decision target: <strong>{{ $clientId ?: 'Select a client first' }}</strong> · {{ $period }} · operator {{ auth()->user()->operator_id ?: 'not configured' }}</p><form method="POST" action="{{ route('billing.decision') }}" onsubmit="return confirm('Submit the selected billing decision for {{ $clientId }} / {{ $period }}?');">@csrf<input type="hidden" name="clientId" value="{{ $clientId }}"><input type="hidden" name="period" value="{{ $period }}"><div class="d-flex gap-2"><button class="btn btn-success" name="decision" value="APPROVE" {{ empty($clientId) || ($statement['billingStatus'] ?? '') !== 'CLOSED' ? 'disabled' : '' }}>Approve</button><button class="btn btn-outline-danger" name="decision" value="REJECT" {{ empty($clientId)?'disabled':'' }}>Reject</button></div></form></div></div>
</div>
@else
<div class="panel p-4 text-center text-muted">Enter a Client ID and period to retrieve a statement. The API reference does not define a client-list endpoint.</div>
@endif
@endsection
