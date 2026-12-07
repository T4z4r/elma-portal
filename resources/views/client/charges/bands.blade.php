@extends('layouts.client')
@section('title','Reference charge bands')
@section('heading','Reference charge bands')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div><h2 class="h5 fw-bold mb-1">Reference charge bands</h2><div class="small-muted">View transaction charges by payment service and amount range.</div></div>
    <a class="btn btn-primary btn-sm" href="{{ route('client.charges.calculator') }}"><i class="bi bi-calculator me-1"></i>Calculate a charge</a>
</div>

<ul class="nav portal-tabs" aria-label="Reference charge band services">
    <li class="nav-item"><a class="nav-link {{ $service==='ALL'?'active':'' }}" href="{{ route('client.charges.bands',['service'=>'ALL']) }}" @if($service==='ALL') aria-current="page" @endif><span class="tab-icon"><i class="bi bi-grid"></i></span><span>All services</span></a></li>
    <li class="nav-item"><a class="nav-link {{ $service==='GEPG'?'active':'' }}" href="{{ route('client.charges.bands',['service'=>'GEPG']) }}" @if($service==='GEPG') aria-current="page" @endif><span class="tab-icon"><i class="bi bi-receipt"></i></span><span>GEPG</span></a></li>
    <li class="nav-item"><a class="nav-link {{ $service==='LUKU'?'active':'' }}" href="{{ route('client.charges.bands',['service'=>'LUKU']) }}" @if($service==='LUKU') aria-current="page" @endif><span class="tab-icon"><i class="bi bi-lightbulb"></i></span><span>LUKU</span></a></li>
</ul>

@forelse($brackets as $serviceName=>$rows)
    <section class="panel p-0 overflow-hidden mb-4">
        <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom"><div><h3 class="section-title mb-1">{{ $serviceName }}</h3><div class="small-muted">{{ data_get($rows->first(),'effective_from')?->format('d M Y') ? 'Effective '.data_get($rows->first(),'effective_from')->format('d M Y') : 'Reference schedule' }}</div></div><span class="badge {{ $serviceName==='GEPG'?'text-bg-primary':'text-bg-info' }}">{{ $rows->count() }} bands</span></div>
        @if($serviceName==='GEPG')<div class="px-3 py-2 small bg-light border-bottom">Amounts below TZS 10,000 have no transaction charge band in this schedule.</div>@endif
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th class="ps-3">Transaction amount (TZS)</th><th class="text-end">Transaction charge (TZS)</th><th class="text-end">Craft fee received (TZS)</th><th class="text-end pe-3">Client fee received (TZS)</th></tr></thead><tbody>
            @foreach($rows as $band)
                <tr><td class="ps-3">{{ number_format($band['minimum_amount'],2) }} – {{ is_null($band['maximum_amount'])?'and above':number_format($band['maximum_amount'],2) }}</td><td class="text-end">{{ number_format($band['transaction_fee'],2) }}</td><td class="text-end">{{ number_format($band['craft_received'],2) }}</td><td class="text-end pe-3 fw-semibold">{{ number_format($band['client_received'],2) }}</td></tr>
            @endforeach
        </tbody></table></div>
    </section>
@empty
    <div class="panel p-5 text-center"><i class="bi bi-table fs-2 text-muted d-block mb-2"></i><div class="fw-semibold">No reference bands are available</div><div class="small-muted mt-1">Please contact your client administrator.</div></div>
@endforelse
@endsection
