@extends('layouts.app')
@section('title','Client details')
@section('heading','Client details')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3"><div><h4 class="fw-bold mb-1">Client {{ $clientId }}</h4><div class="small-muted">Monthly billing and transaction details for {{ $period }}</div></div><div class="d-flex gap-2">@can('clients.manage')<a class="btn btn-outline-primary btn-sm" href="{{ route('clients.users.index',$clientId) }}"><i class="bi bi-person-lines-fill me-1"></i>Client users</a>@endcan<a class="btn btn-outline-secondary btn-sm" href="{{ route('clients.index',['period'=>$period]) }}"><i class="bi bi-arrow-left me-1"></i>Back to Clients</a></div></div>
<div class="panel p-3 mb-3"><form method="GET" action="{{ route('clients.index') }}" class="row g-2 align-items-end"><div class="col-sm-5 col-lg-4"><label class="form-label small" for="client-id">Look up another client</label><input class="form-control" id="client-id" name="clientId" value="{{ $clientId }}" required></div><div class="col-sm-4 col-lg-3"><label class="form-label small" for="period">Billing period</label><input class="form-control" id="period" type="month" name="period" value="{{ $period }}" required></div><div class="col-sm-auto"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Open client</button></div></form></div>
@if($statementError)<div class="alert alert-warning">{{ $statementError }}</div>@endif
@if($statement)
<section class="row g-3 mb-3">
    @foreach([['Successful transactions',$statement['successfulTransactions']??null,false],['Client profit / commission',$statement['clientCommission']??null,true],['Net payable',$statement['netPayable']??null,true],['Payment status',$statement['paymentStatus']??null,false]] as [$label,$value,$money])
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">{{ $label }}</div><div class="value mt-2">{{ is_null($value)?'—':($money?'TZS '.number_format((float)$value,2):$value) }}</div></div></div>
    @endforeach
</section>
<section class="panel p-3 mb-3"><div class="section-title mb-2">Billing statement</div><div class="table-responsive"><table class="table table-sm mb-0"><tbody>
@foreach(['totalTransactionFees'=>'Total transaction fees','nmbShare'=>'NMB share','craftSettlement'=>'Craft settlement','craftShare'=>'Craft Silicon share','clientCommission'=>'Client commission / profit','adjustments'=>'Adjustments','taxAmount'=>'Tax amount','netPayable'=>'Net payable','taxStatus'=>'Tax status','billingStatus'=>'Billing status','paymentStatus'=>'Payment status'] as $key=>$label)
<tr><th class="text-muted fw-normal">{{ $label }}</th><td class="text-end fw-semibold">{{ in_array($key,['taxStatus','billingStatus','paymentStatus'])?($statement[$key]??'—'):(is_null($statement[$key]??null)?'—':'TZS '.number_format((float)$statement[$key],2)) }}</td></tr>
@endforeach
</tbody></table></div></section>
@endif
<section class="panel p-3" id="client-transactions"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-title">Transactions</div><div class="small-muted">{{ number_format($totalTransactions) }} matching records for {{ $period }}</div></div></div>
@if($transactionsError)<div class="alert alert-warning mb-0">{{ $transactionsError }}</div>@else
@include('transactions._table',['payments'=>$transactions,'referenceBreakdowns'=>$transactionBreakdowns])
@if($previousTransactionsUrl || $nextTransactionsUrl)<div class="d-flex justify-content-end gap-2 mt-3">@if($previousTransactionsUrl)<a class="btn btn-outline-secondary btn-sm" href="{{ $previousTransactionsUrl }}">Previous</a>@endif @if($nextTransactionsUrl)<a class="btn btn-outline-primary btn-sm" href="{{ $nextTransactionsUrl }}">Next</a>@endif</div>@endif
@endif
</section>
@endsection
