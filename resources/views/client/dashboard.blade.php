@extends('layouts.client')
@section('title','Dashboard')
@section('heading','Client dashboard')
@section('content')
<div class="client-welcome mb-3">
    <div class="client-welcome-mark"><i class="bi bi-buildings" aria-hidden="true"></i></div>
    <div class="client-welcome-copy"><div class="client-welcome-kicker">Client portal</div><h2 class="client-welcome-title">Welcome back, {{ auth('client')->user()->name }}</h2><div class="client-welcome-meta"><span><i class="bi bi-building me-1"></i>{{ auth('client')->user()->client_id }}</span><span><i class="bi bi-calendar3 me-1"></i>{{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</span></div></div>
    <a class="btn btn-light client-welcome-action" href="{{ route('client.transactions') }}"><i class="bi bi-arrow-left-right me-1"></i>View transactions<i class="bi bi-arrow-up-right ms-2" aria-hidden="true"></i></a>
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
                    @php($normalizedStatus = \App\Support\PaymentStatus::normalize($payment['status'] ?? ''))
                    @php($statusStyle = match($normalizedStatus) { 'SUCCESS' => 'status-success', 'ACCEPTED' => 'status-accepted', 'PENDING', 'PROCESSING' => 'status-pending', 'FAILED', 'REVERSED' => 'status-failed', default => 'status-neutral' })
                    <tr><td class="small-muted">{{ !empty($payment['paymentDate'])?\Illuminate\Support\Carbon::parse($payment['paymentDate'])->format('d M Y H:i'):'—' }}</td><td class="font-monospace">{{ \App\Support\TransactionReference::display($payment['transactionId']??null,(string)($payment['service']??'')) }}</td><td><span class="badge service-badge {{ ($payment['service']??'')==='GEPG'?'service-gepg':'service-luku' }}">{{ $payment['service']??'—' }}</span></td><td class="text-end text-nowrap">TZS {{ number_format((float)($payment['amount']??0),2) }}</td><td class="text-end text-nowrap">TZS {{ number_format((float)($payment['transactionFee']??0),2) }}</td><td class="text-end text-nowrap">{{ $breakdown?'TZS '.number_format((float)$breakdown['craft_share'],2):'—' }}</td><td class="text-end text-nowrap">{{ $breakdown?'TZS '.number_format((float)$breakdown['client_share'],2):'—' }}</td><td><span class="badge status-badge {{ $statusStyle }}"><span class="status-dot" aria-hidden="true"></span>{{ $normalizedStatus === 'ACCEPTED' ? 'SUCCESS' : \App\Support\PaymentStatus::label($payment['status']??'') }}</span></td></tr>
                @empty<tr><td colspan="8" class="text-center text-secondary py-4">No transactions were returned for this month.</td></tr>@endforelse
            </tbody></table></div>
            <div class="small-muted mt-2">* Revenue shares are estimates from the applicable reference fee band.</div>
        </section>
    </div>
</div>
@endsection

@push('styles')
<style>
    .client-welcome{position:relative;display:flex;align-items:center;gap:1rem;overflow:hidden;padding:1.2rem 1.35rem;border:1px solid #344858;border-left:5px solid #ffac42;border-radius:.55rem;background:linear-gradient(115deg,#253541 0%,#354b59 62%,#405866 100%);color:#fff;box-shadow:0 5px 16px rgba(29,43,52,.16)}
    .client-welcome:after{content:"";position:absolute;width:210px;height:210px;right:18%;top:-145px;border:1px solid rgba(255,255,255,.08);border-radius:50%;box-shadow:0 0 0 24px rgba(255,255,255,.025),0 0 0 48px rgba(255,255,255,.02);pointer-events:none}
    .client-welcome-mark{width:54px;height:54px;display:grid;place-items:center;flex:0 0 54px;border:1px solid rgba(255,255,255,.2);border-radius:14px;background:rgba(255,255,255,.1);color:#ffbd66;font-size:1.45rem}
    .client-welcome-copy{min-width:0;position:relative;z-index:1}.client-welcome-kicker{color:#ffbf70;font-size:.68rem;font-weight:750;letter-spacing:.12em;text-transform:uppercase}.client-welcome-title{margin:.18rem 0 .38rem;font-size:1.2rem;font-weight:700}.client-welcome-meta{display:flex;flex-wrap:wrap;gap:.35rem 1rem;color:#d1dbe0;font-size:.78rem}.client-welcome-action{position:relative;z-index:1;margin-left:auto;white-space:nowrap;border:0;color:#34434d;font-size:.82rem;font-weight:650;box-shadow:0 2px 5px rgba(0,0,0,.12)}.client-welcome-action:hover{background:#fff1dc;color:#263742}
    .status-badge{display:inline-flex;align-items:center;gap:.42rem;padding:.38rem .62rem;border:1px solid transparent;border-radius:999px;font-size:.69rem;font-weight:750;letter-spacing:.025em;white-space:nowrap}.status-dot{width:7px;height:7px;flex:0 0 7px;border-radius:50%;background:currentColor;box-shadow:0 0 0 2px rgba(255,255,255,.72)}.status-success{color:#176c4a;background:#e5f5ec;border-color:#b9e3ca}.status-accepted{color:#17657a;background:#e4f4f7;border-color:#b8e0e8}.status-pending{color:#875d08;background:#fff4d9;border-color:#f2dfa9}.status-failed{color:#9b3440;background:#fdebed;border-color:#f2c3c8}.status-neutral{color:#515c66;background:#edf0f2;border-color:#d5dade}.service-badge{padding:.32rem .55rem;border:1px solid transparent;border-radius:.35rem;font-size:.68rem;font-weight:750;letter-spacing:.04em}.service-gepg{color:#165c91;background:#e7f1f9;border-color:#c6dfef}.service-luku{color:#137166;background:#e5f5f1;border-color:#bee6dc}
    @media(max-width:575px){.client-welcome{align-items:flex-start;flex-wrap:wrap;padding:1rem}.client-welcome-mark{width:44px;height:44px;flex-basis:44px;font-size:1.2rem}.client-welcome-title{font-size:1.05rem}.client-welcome-action{width:100%;margin:0;text-align:center}}
</style>
@endpush
