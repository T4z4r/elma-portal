@extends('layouts.client')
@section('title','Billing')
@section('content')
<div class="mb-3"><h1 class="h4 fw-bold mb-1">Billing</h1><div class="small-muted">Monthly statement for {{ auth('client')->user()->client_id }}.</div></div>
<section class="panel p-3 mb-3"><form method="GET" action="{{ route('client.billing') }}" class="row g-2 align-items-end"><div class="col-sm-5 col-md-4"><label class="form-label small" for="period">Billing month</label><input class="form-control" id="period" type="month" name="period" max="{{ now()->format('Y-m') }}" value="{{ $period }}" required></div><div class="col-auto"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Load statement</button></div></form></section>

@if($error)<div class="alert alert-warning">{{ $error }}</div>@endif
@if($error && $invoice)<div class="mb-3"><a class="btn btn-outline-primary" href="{{ route('client.invoices.show',$invoice) }}"><i class="bi bi-receipt me-1"></i>View existing invoice</a></div>@endif
@if(is_array($statement))
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><div><h2 class="h5 fw-bold mb-1">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m',$period)->format('F Y') }}</h2><div class="small-muted">Statement status: {{ $billingBreakdown['billingStatus']??'Unavailable' }}</div></div><span class="badge text-bg-light border">Payment status: {{ $billingBreakdown['paymentStatus']??'Unavailable' }}</span></div>
    <section class="panel p-3 mb-3"><div class="section-title mb-2">Statement breakdown</div><div class="table-responsive"><table class="table table-sm mb-0"><tbody>
        @foreach([
            'successfulTransactions'=>'Successful transactions',
            'transactionCharges'=>'Transaction charges',
            'craftSettlement'=>'Craft settlement',
            'craftFeeReceived'=>'Craft Silicon share',
            'clientFeeReceived'=>'Client commission',
            'adjustments'=>'Adjustments',
            'taxAmount'=>'Tax amount',
            'netPayable'=>'Net payable',
            'taxStatus'=>'Tax status',
            'billingStatus'=>'Billing status',
            'paymentStatus'=>'Payment status',
        ] as $key=>$label)
            @php($value=$billingBreakdown[$key]??null)
            <tr><th class="text-muted fw-normal">{{ $label }}</th><td class="text-end fw-semibold">@if(is_null($value))—@elseif($key==='successfulTransactions'){{ number_format((int)$value) }}@elseif(in_array($key,['taxStatus','billingStatus','paymentStatus'],true)){{ $value }}@else<span class="text-nowrap">TZS {{ number_format((float)$value,2) }}</span>@endif</td></tr>
        @endforeach
    </tbody></table></div><div class="small-muted mt-2">Billing totals are from your gateway statement.</div></section>

    <section class="panel p-3 mb-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3"><div><h2 class="h6 fw-bold mb-1">Invoice</h2><div class="small-muted">Create an invoice for this billing period.</div></div>@if($invoice)<a class="btn btn-outline-primary" href="{{ route('client.invoices.show',$invoice) }}"><i class="bi bi-receipt me-1"></i>View invoice</a>@elseif((int)($billingBreakdown['successfulTransactions']??0)>0 && (float)($billingBreakdown['netPayable']??0)>0)<form method="POST" action="{{ route('client.invoices.generate') }}" class="d-flex flex-wrap align-items-end gap-2">@csrf<input type="hidden" name="period" value="{{ $period }}"><div><label class="form-label small mb-1" for="billedToAddress">Billing address</label><input class="form-control" id="billedToAddress" name="billedToAddress" maxlength="1000" placeholder="Enter billing address"></div><button class="btn btn-primary"><i class="bi bi-file-earmark-plus me-1"></i>Raise invoice</button></form>@else<div class="small-muted">An invoice is available once the statement has successful transactions and a positive amount due.</div>@endif</div></section>
@elseif(!$error)
    <div class="alert alert-info">No statement was returned for this month.</div>
    @if($invoice)<div class="mb-3"><a class="btn btn-outline-primary" href="{{ route('client.invoices.show',$invoice) }}"><i class="bi bi-receipt me-1"></i>View existing invoice</a></div>@endif
@endif

<section class="panel p-3" id="billable-transactions"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h2 class="h6 fw-bold mb-1">Billable transactions</h2><div class="small-muted">{{ number_format($billableTransactionCount) }} fee-bearing transactions shown · {{ number_format($successfulTransactionTotal) }} SUCCESS records for {{ \Illuminate\Support\Carbon::createFromFormat('Y-m',$period)->format('F Y') }}</div></div></div>
    @if($transactionsError)<div class="alert alert-warning mb-0">{{ $transactionsError }}</div>@elseif($transactions)
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Date</th><th>Reference</th><th>Client</th><th>Service</th><th class="text-end">Principal (TZS)</th><th class="text-end">Transaction charges (TZS)</th><th class="text-end">Band fee (TZS)</th><th class="text-end">Craft settlement (TZS)</th><th class="text-end">Craft Silicon share* (TZS)</th><th class="text-end">Client commission* (TZS)</th><th>Status</th></tr></thead><tbody>
        @foreach($transactions as $index=>$payment)@php($band=$breakdowns[$index]??null)<tr><td class="small-muted">{{ !empty($payment['paymentDate'])?\Illuminate\Support\Carbon::parse($payment['paymentDate'])->format('d M Y H:i'):'—' }}</td><td class="font-monospace">{{ \App\Support\TransactionReference::display($payment['transactionId']??null,(string)($payment['service']??'')) }}</td><td>{{ $payment['clientId']??'—' }}</td><td><span class="badge {{ ($payment['service']??'')==='GEPG'?'text-bg-primary':'text-bg-info' }}">{{ $payment['service']??'—' }}</span></td><td class="text-end text-nowrap">{{ number_format((float)($payment['amount']??0),2) }}</td><td class="text-end text-nowrap">{{ number_format((float)($payment['transactionFee']??0),2) }}</td><td class="text-end text-nowrap">{{ $band?number_format((float)$band['fee'],2):'—' }}</td><td class="text-end text-nowrap">{{ $band?number_format((float)$band['craft_settlement'],2):'—' }}</td><td class="text-end text-nowrap">{{ $band?number_format((float)$band['craft_share'],2):'—' }}</td><td class="text-end text-nowrap">{{ $band?number_format((float)$band['client_share'],2):'—' }}</td><td><span class="badge text-bg-success">{{ \App\Support\PaymentStatus::label($payment['status']??'SUCCESS') }}</span></td></tr>@endforeach
        </tbody></table></div>
        <div class="small-muted mt-2">* Craft and client fee shares use configured reference bands where available; transaction charges are returned by the gateway.</div>
    @else
        <div class="text-center text-secondary py-4">No billable transactions found for this month.</div>
    @endif
    <div class="d-flex justify-content-end gap-2 mt-3">@if($previousTransactionsUrl)<a class="btn btn-outline-secondary btn-sm" href="{{ $previousTransactionsUrl }}">Previous</a>@endif @if($nextTransactionsUrl)<a class="btn btn-primary btn-sm" href="{{ $nextTransactionsUrl }}">Next</a>@endif</div>
</section>
@endsection
