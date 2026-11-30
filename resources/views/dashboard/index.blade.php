@extends('layouts.app')
@section('title','Dashboard')
@section('heading','Management overview')

@push('styles')
<style>
    .dashboard{--dash-ink:#353b40;--dash-muted:#737a80;--dash-line:#e1e3e5;--dash-orange:#f0a137;--dash-blue:#2784c7;--dash-green:#168f73;--dash-red:#c94a45;--dash-amber:#b7791f}
    .dash-toolbar,.dash-panel,.dash-stat{background:#fff;border:1px solid var(--dash-line);border-radius:5px;box-shadow:0 2px 7px rgba(33,39,44,.045)}
    .dash-toolbar{padding:16px 18px;margin-bottom:18px}
    .dash-toolbar-title{font-size:.85rem;font-weight:700;color:var(--dash-ink)}
    .dash-toolbar .form-label{font-size:.7rem;font-weight:700;color:var(--dash-muted);text-transform:uppercase;letter-spacing:.045em;margin-bottom:5px}
    .dash-toolbar .form-control,.dash-toolbar .form-select{min-height:38px;border-color:#d7dade;font-size:.82rem}
    .dash-toolbar .btn{min-height:38px}
    .dash-stat{position:relative;padding:17px 18px;height:100%;overflow:hidden}
    .dash-stat:before{content:"";position:absolute;inset:0 auto 0 0;width:3px;background:var(--stat-color,var(--dash-orange))}
    .dash-stat-label{font-size:.72rem;font-weight:700;color:var(--dash-muted);text-transform:uppercase;letter-spacing:.045em}
    .dash-stat-value{font-size:clamp(1.2rem,1.8vw,1.65rem);font-weight:700;letter-spacing:-.035em;line-height:1.15;color:var(--dash-ink);margin-top:10px;overflow-wrap:anywhere}
    .dash-stat-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:5px;background:color-mix(in srgb,var(--stat-color,var(--dash-orange)) 12%,white);color:var(--stat-color,var(--dash-orange));font-size:1rem}
    .dash-section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:15px}
    .dash-section-title{font-size:.9rem;font-weight:700;color:var(--dash-ink);margin:0}
    .dash-section-subtitle{font-size:.74rem;color:var(--dash-muted);margin-top:4px}
    .dash-panel{padding:18px;height:100%}
    .dash-progress{height:8px;background:#eceeef;border-radius:10px;overflow:hidden}
    .dash-progress .progress-bar{background:var(--dash-green);border-radius:10px}
    .dash-rate{font-size:2.4rem;font-weight:700;letter-spacing:-.05em;color:var(--dash-ink);line-height:1}
    .dash-status-list{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:20px}
    .dash-status{padding:11px 12px;background:#f6f7f8;border-radius:4px;min-width:0}
    .dash-status-label{display:flex;align-items:center;gap:6px;font-size:.69rem;color:var(--dash-muted);white-space:nowrap}
    .dash-status-value{font-weight:700;font-size:1rem;color:var(--dash-ink);margin-top:5px}
    .dash-service{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:13px 0;border-bottom:1px solid #eceeef}
    .dash-service:last-child{border-bottom:0;padding-bottom:0}
    .dash-service:first-child{padding-top:2px}
    .dash-service-mark{width:34px;height:34px;display:grid;place-items:center;border-radius:4px;font-size:.73rem;font-weight:800;letter-spacing:.02em}
    .dash-service-mark.gepg{background:#eaf3fb;color:#236fa9}.dash-service-mark.luku{background:#e6f5f2;color:#168778}
    .dash-service-name{font-weight:700;font-size:.82rem;color:var(--dash-ink)}
    .dash-service-meta{font-size:.72rem;color:var(--dash-muted);margin-top:3px}
    .dash-service-amount{text-align:right;font-size:.82rem;font-weight:700;color:var(--dash-ink);white-space:nowrap}
    .dash-note{font-size:.74rem;color:var(--dash-muted);line-height:1.5}
    .dash-freshness{display:flex;align-items:center;gap:7px;font-size:.72rem;color:var(--dash-muted)}
    .dash-freshness i{color:var(--dash-green)}
    .dash-table .table{font-size:.78rem;margin:0}
    .dash-table .table thead th{white-space:nowrap;background:#f7f8f9;padding:10px 12px}
    .dash-table .table td{padding:10px 12px}
    .dash-table .badge{font-size:.66rem;font-weight:700;letter-spacing:.02em}
    .dash-alert{border:0;border-left:3px solid var(--dash-orange);border-radius:4px;background:#fff7eb;color:#70511f;font-size:.78rem}
    .dash-link{font-size:.75rem;font-weight:700;text-decoration:none;color:var(--dash-blue)}
    .dash-link:hover{text-decoration:underline;color:#176da9}
    @media(max-width:767px){.dash-toolbar{padding:14px}.dash-stat{padding:14px}.dash-panel{padding:15px}.dash-status-list{grid-template-columns:1fr 1fr 1fr}}
    @media(max-width:420px){.dash-status-list{grid-template-columns:1fr}.dash-status{display:flex;align-items:center;justify-content:space-between}.dash-status-value{margin:0}}
</style>
@endpush

@section('content')
<div class="dashboard">
    <section class="dash-toolbar" aria-label="Dashboard filters">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div>
                <div class="dash-toolbar-title">Payment activity</div>
                <div class="dash-section-subtitle">Filter gateway records by period and service · dates use EAT (UTC+03:00)</div>
            </div>
            <div class="dash-freshness"><i class="bi bi-arrow-repeat"></i><span>Updated {{ $refreshedAt->format('d M Y, H:i:s T') }}</span></div>
        </div>
        <form class="row g-2 align-items-end" method="GET">
            <div class="col-6 col-md-3"><label class="form-label" for="fromDate">From date</label><input id="fromDate" class="form-control" type="date" name="fromDate" value="{{ $from }}"></div>
            <div class="col-6 col-md-3"><label class="form-label" for="toDate">To date</label><input id="toDate" class="form-control" type="date" name="toDate" value="{{ $to }}"></div>
            <div class="col-12 col-md-3"><label class="form-label" for="service">Service</label><select id="service" class="form-select" name="service"><option value="ALL" @selected($service==='ALL')>All services</option><option value="GEPG" @selected($service==='GEPG')>GEPG</option><option value="LUKU" @selected($service==='LUKU')>LUKU</option></select></div>
            <div class="col-12 col-md-3 d-grid"><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply filters</button></div>
        </form>
    </section>

    @if($error)
        <div class="alert dash-alert mb-3"><strong>Gateway data unavailable.</strong> {{ $error }} Check the API URL and admin credentials.</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="dash-note">{{ $scope }} {{ $scopePages > 1 ? 'Figures below cover only this page; matching records continue on additional pages.' : 'All matching records fit on this page.' }}</div>
        @if($scopePages > 1)<a class="dash-link" href="{{ route('transactions.index',['fromDate'=>$from,'toDate'=>$to,'service'=>$service,'pageSize'=>200]) }}">Browse all matching pages <i class="bi bi-arrow-right"></i></a>@endif
    </div>

    <section class="row g-3 mb-4" aria-label="Payment summary">
        @foreach([
            ['Transactions returned',number_format($summary['returned']),'bi-arrow-left-right','#2784c7'],
            ['Successful',number_format($summary['success']),'bi-check2-circle','#168f73'],
            ['Pending',number_format($summary['pending']),'bi-hourglass-split','#b7791f'],
            ['Failed / reversed',number_format($summary['failed']),'bi-exclamation-circle','#c94a45'],
            ['Successful principal','TZS '.number_format($summary['value'],2),'bi-cash-stack','#2784c7'],
            ['Transaction fees','TZS '.number_format($summary['fees'],2),'bi-receipt','#d58b25'],
        ] as $metric)
            <div class="col-12 col-sm-6 col-xl-4"><article class="dash-stat" style="--stat-color:{{ $metric[3] }}"><div class="d-flex justify-content-between align-items-start gap-2"><div class="min-w-0"><div class="dash-stat-label">{{ $metric[0] }}</div><div class="dash-stat-value">{{ $metric[1] }}</div></div><div class="dash-stat-icon"><i class="bi {{ $metric[2] }}"></i></div></div></article></div>
        @endforeach
    </section>

    <section class="row g-3 mb-4">
        <div class="col-12 col-xl-5">
            <article class="dash-panel">
                <div class="dash-section-head"><div><h2 class="dash-section-title">Success rate</h2><div class="dash-section-subtitle">Of the payments returned for this filter</div></div><span class="dash-service-mark luku"><i class="bi bi-activity"></i></span></div>
                <div class="d-flex align-items-end gap-2"><div class="dash-rate">{{ $summary['successRate'] }}%</div><div class="dash-note pb-1">{{ number_format($summary['success']) }} successful of {{ number_format($summary['returned']) }}</div></div>
                <div class="dash-progress mt-3" role="progressbar" aria-label="Payment success rate" aria-valuenow="{{ $summary['successRate'] }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:{{ $summary['successRate'] }}%"></div></div>
                <div class="dash-status-list">
                    <div class="dash-status"><div class="dash-status-label"><i class="bi bi-check-circle-fill text-success"></i>Successful</div><div class="dash-status-value">{{ number_format($summary['success']) }}</div></div>
                    <div class="dash-status"><div class="dash-status-label"><i class="bi bi-clock-fill" style="color:#b7791f"></i>Pending</div><div class="dash-status-value">{{ number_format($summary['pending']) }}</div></div>
                    <div class="dash-status"><div class="dash-status-label"><i class="bi bi-x-circle-fill text-danger"></i>Failed / reversed</div><div class="dash-status-value">{{ number_format($summary['failed']) }}</div></div>
                </div>
                <p class="dash-note mt-3 mb-0">Payments with gateway status <strong>SUCCESS</strong> or <strong>ACCEPTED</strong> are counted as successful in this dashboard.</p>
            </article>
        </div>
        <div class="col-12 col-xl-7">
            <article class="dash-panel">
                <div class="dash-section-head"><div><h2 class="dash-section-title">Service breakdown</h2><div class="dash-section-subtitle">Successful principal amount by payment service</div></div><i class="bi bi-grid-3x3-gap text-warning fs-5"></i></div>
                @forelse($byService as $name=>$stats)
                    <div class="dash-service">
                        <div class="d-flex align-items-center gap-3 min-w-0"><span class="dash-service-mark {{ $name==='GEPG'?'gepg':'luku' }}">{{ $name }}</span><div class="min-w-0"><div class="dash-service-name">{{ $name==='GEPG'?'Government e-Payment Gateway':'LUKU electricity' }}</div><div class="dash-service-meta">{{ number_format($stats['count']) }} returned · {{ number_format($stats['success']) }} successful</div></div></div>
                        <div class="dash-service-amount">TZS {{ number_format($stats['value'],2) }}</div>
                    </div>
                @empty
                    <div class="text-center py-4"><div class="dash-service-mark mx-auto mb-2" style="background:#f1f2f3;color:#82888d"><i class="bi bi-inbox"></i></div><div class="dash-service-name">No matching transactions</div><div class="dash-note mt-1">Try a different date range or service.</div></div>
                @endforelse
                <div class="dash-note mt-3">Gateway reports {{ number_format($summary['totalRecords']) }} matching records. Amounts are shown in TZS.</div>
            </article>
        </div>
    </section>

    <section class="dash-panel p-0 overflow-hidden">
        <div class="px-3 px-md-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div><h2 class="dash-section-title">Recent transactions</h2><div class="dash-section-subtitle">Latest records on the returned gateway page</div></div>
            <div class="d-flex gap-2"><a href="{{ route('transactions.export',['fromDate'=>$from,'toDate'=>$to,'service'=>$service]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i>Download CSV</a><a href="{{ route('transactions.index',['fromDate'=>$from,'toDate'=>$to,'service'=>$service,'pageSize'=>200]) }}" class="btn btn-outline-primary btn-sm">View transactions <i class="bi bi-arrow-right ms-1"></i></a></div>
        </div>
        <div class="dash-table">@include('transactions._table',['payments'=>array_slice($payments,0,10),'referenceBreakdowns'=>$referenceBreakdowns])</div>
        <div class="px-3 px-md-4 py-2 border-top dash-note">{{ $scope }} @if($scopePages > 1)Dashboard figures are partial; use the paginated transaction list for the full range.@endif</div>
    </section>
</div>
@endsection
