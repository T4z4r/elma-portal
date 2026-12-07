@extends('layouts.client')
@section('title','Dashboard')
@section('heading','Client dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div><div class="small-muted">Welcome, {{ auth('client')->user()->name }}</div><div class="small-muted">{{ auth('client')->user()->client_id }} · Activity from {{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</div></div>
    <a class="btn btn-primary btn-sm" href="{{ route('client.transactions') }}"><i class="bi bi-arrow-left-right me-1"></i>View transactions</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="metric"><div class="d-flex justify-content-between align-items-start"><div><div class="metric-label">Transactions this month</div><div class="metric-value">{{ number_format($summary['transactions']) }}</div></div><span class="metric-icon"><i class="bi bi-arrow-left-right"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="d-flex justify-content-between align-items-start"><div><div class="metric-label">Successful on this page</div><div class="metric-value">{{ number_format($summary['successful']) }}</div></div><span class="metric-icon"><i class="bi bi-check2-circle"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="d-flex justify-content-between align-items-start"><div><div class="metric-label">Successful transaction value</div><div class="metric-value">TZS {{ number_format($summary['amount'], 2) }}</div></div><span class="metric-icon"><i class="bi bi-cash-stack"></i></span></div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="d-flex justify-content-between align-items-start"><div><div class="metric-label">Transaction charges</div><div class="metric-value">TZS {{ number_format($summary['fees'], 2) }}</div></div><span class="metric-icon"><i class="bi bi-receipt"></i></span></div></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        @if($error)<div class="alert alert-warning">{{ $error }}</div>@endif
        <section class="panel p-3 h-100">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><div><h2 class="section-title mb-1">Recent transactions</h2><div class="small-muted">Latest activity for your client account</div></div><a class="btn btn-sm btn-outline-secondary" href="{{ route('client.transactions') }}">All transactions</a></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Date</th><th>Reference</th><th>Service</th><th class="text-end">Amount</th><th>Status</th></tr></thead><tbody>
                @forelse($payments as $payment)
                    <tr><td class="small-muted">{{ !empty($payment['paymentDate'])?\Illuminate\Support\Carbon::parse($payment['paymentDate'])->format('d M Y H:i'):'—' }}</td><td class="font-monospace">{{ \App\Support\TransactionReference::display($payment['transactionId']??null,(string)($payment['service']??'')) }}</td><td><span class="badge {{ ($payment['service']??'')==='GEPG'?'text-bg-primary':'text-bg-info' }}">{{ $payment['service']??'—' }}</span></td><td class="text-end">TZS {{ number_format((float)($payment['amount']??0),2) }}</td><td>{{ \App\Support\PaymentStatus::label($payment['status']??'') }}</td></tr>
                @empty<tr><td colspan="5" class="text-center text-secondary py-4">No transactions were returned for this month.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel p-3 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3"><div><h2 class="section-title mb-1">Current billing</h2><div class="small-muted">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m',$period)->format('F Y') }}</div></div><a class="btn btn-sm btn-outline-secondary" href="{{ route('client.billing') }}">Statements</a></div>
            @if($billingError)<div class="alert alert-warning small mb-0">{{ $billingError }}</div>
            @elseif(is_array($statement))
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="small-muted">Successful transactions</span><strong>{{ isset($statement['successfulTransactions'])?number_format((int)$statement['successfulTransactions']):'—' }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="small-muted">Transaction charges</span><strong>{{ isset($statement['totalTransactionFees'])?'TZS '.number_format((float)$statement['totalTransactionFees'],2):'—' }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="small-muted">Client commission</span><strong>{{ isset($statement['clientCommission'])?'TZS '.number_format((float)$statement['clientCommission'],2):'—' }}</strong></div>
                <div class="d-flex justify-content-between py-2"><span class="small-muted">Net payable</span><strong class="text-success">{{ isset($statement['netPayable'])?'TZS '.number_format((float)$statement['netPayable'],2):'—' }}</strong></div>
                <div class="mt-3"><span class="badge text-bg-light border">{{ $statement['billingStatus']??'Statement available' }}</span></div>
            @else<div class="text-center text-secondary py-4">No current month statement is available.</div>@endif
        </section>
    </div>
</div>
@endsection
