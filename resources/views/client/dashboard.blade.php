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
    <div class="col-12">
        @if($error)<div class="alert alert-warning">{{ $error }}</div>@endif
        <section class="panel p-3 h-100">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><div><h2 class="section-title mb-1">Recent transactions</h2><div class="small-muted">Latest activity for your client account</div></div><a class="btn btn-sm btn-outline-secondary" href="{{ route('client.transactions') }}">All transactions</a></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Date</th><th>Reference</th><th>Service</th><th class="text-end">Amount</th><th class="text-end">Transaction charges</th><th class="text-end">Craft Silicon share*</th><th class="text-end">{{ auth('client')->user()->name }} share*</th><th>Status</th></tr></thead><tbody>
                @forelse($payments as $index => $payment)
                    @php($breakdown = $breakdowns[$index] ?? null)
                    <tr><td class="small-muted">{{ !empty($payment['paymentDate'])?\Illuminate\Support\Carbon::parse($payment['paymentDate'])->format('d M Y H:i'):'—' }}</td><td class="font-monospace">{{ \App\Support\TransactionReference::display($payment['transactionId']??null,(string)($payment['service']??'')) }}</td><td><span class="badge {{ ($payment['service']??'')==='GEPG'?'text-bg-primary':'text-bg-info' }}">{{ $payment['service']??'—' }}</span></td><td class="text-end text-nowrap">TZS {{ number_format((float)($payment['amount']??0),2) }}</td><td class="text-end text-nowrap">TZS {{ number_format((float)($payment['transactionFee']??0),2) }}</td><td class="text-end text-nowrap">{{ $breakdown?'TZS '.number_format((float)$breakdown['craft_share'],2):'—' }}</td><td class="text-end text-nowrap">{{ $breakdown?'TZS '.number_format((float)$breakdown['client_share'],2):'—' }}</td><td>{{ \App\Support\PaymentStatus::label($payment['status']??'') }}</td></tr>
                @empty<tr><td colspan="8" class="text-center text-secondary py-4">No transactions were returned for this month.</td></tr>@endforelse
            </tbody></table></div>
            <div class="small-muted mt-2">* Revenue shares are estimates from the applicable reference fee band.</div>
        </section>
    </div>
</div>
@endsection
