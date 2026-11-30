@extends('layouts.app')
@section('title','Reference charge schedule')
@section('heading','Reference charge schedule')
@push('styles')
<style>
    .fee-tabs{display:flex;gap:7px;flex-wrap:wrap;border:0;margin-bottom:18px}
    .fee-tabs .nav-item{margin:0}
    .fee-tabs .nav-link{display:flex;align-items:center;gap:9px;padding:10px 16px;border:1px solid #d6d9dc;border-radius:5px;background:#f4f5f6;color:#545c63;font-size:.83rem;font-weight:650;transition:background-color .15s ease,border-color .15s ease,color .15s ease,box-shadow .15s ease}
    .fee-tabs .nav-link:hover{background:#fff;border-color:#efb35f;color:#333}
    .fee-tabs .nav-link.active{background:#fff7eb;border-color:#f0a137;color:#74480b;box-shadow:inset 0 -3px 0 #f0a137}
    .fee-tabs .tab-icon{width:27px;height:27px;display:grid;place-items:center;background:#fff;border:1px solid #e5e7e9;border-radius:4px;color:#70777c}
    .fee-tabs .nav-link.active .tab-icon{background:#f0a137;border-color:#f0a137;color:#fff}
    .fee-tabs .tab-count{margin-left:3px;padding:2px 7px;border-radius:10px;background:#e8eaec;color:#5b6268;font-size:.68rem;font-weight:700}
    .fee-tabs .nav-link.active .tab-count{background:#f4d6a9;color:#74480b}
    @media(max-width:460px){.fee-tabs{display:grid;grid-template-columns:1fr}.fee-tabs .nav-link{justify-content:space-between}}
</style>
@endpush
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div><h2 class="h4 fw-bold mb-1">Published fee bands</h2><div class="small-muted">Reference schedule with NMB and Craft Silicon settlement split</div></div>
    <a class="btn btn-outline-primary btn-sm" href="{{ route('charges.index') }}"><i class="bi bi-calculator me-1"></i>Get live fee quote</a>
</div>
<div class="alert alert-warning"><strong>Reference schedule only.</strong> NMB retains 60% of each fee. The remaining 40% is the Craft settlement, split 20% to Craft Silicon and 80% to the client. Gateway configuration may change; use the live quote page and gateway API as the authoritative current charge.</div>
<ul class="nav fee-tabs" aria-label="Reference fee schedule services">
    <li class="nav-item"><a class="nav-link {{ $service==='ALL'?'active':'' }}" href="{{ route('charges.schedule',['service'=>'ALL']) }}" @if($service==='ALL') aria-current="page" @endif><span class="tab-icon"><i class="bi bi-grid"></i></span><span>All services</span><span class="tab-count">26</span></a></li>
    <li class="nav-item"><a class="nav-link {{ $service==='GEPG'?'active':'' }}" href="{{ route('charges.schedule',['service'=>'GEPG']) }}" @if($service==='GEPG') aria-current="page" @endif><span class="tab-icon"><i class="bi bi-bank"></i></span><span>GEPG</span><span class="tab-count">10 bands</span></a></li>
    <li class="nav-item"><a class="nav-link {{ $service==='LUKU'?'active':'' }}" href="{{ route('charges.schedule',['service'=>'LUKU']) }}" @if($service==='LUKU') aria-current="page" @endif><span class="tab-icon"><i class="bi bi-lightbulb"></i></span><span>LUKU</span><span class="tab-count">16 bands</span></a></li>
</ul>

@forelse($brackets as $serviceName=>$rows)
    <section class="panel p-0 overflow-hidden mb-4">
        <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
            <div><h3 class="section-title mb-1">{{ $serviceName }} fee schedule</h3><div class="small-muted">Version v1 · Effective 1 November 2026 · Source: Craft Silicon GePG/LUKU Fee NMB Included</div></div>
            <span class="badge {{ $serviceName==='GEPG'?'text-bg-primary':'text-bg-success' }}">{{ $rows->count() }} bands</span>
        </div>
        @if($serviceName==='GEPG')<div class="px-3 py-2 small bg-light border-bottom">The reference states that amounts below TZS 10,000 have no fee band, so no fee or commission is charged.</div>@endif
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th class="ps-3">Transaction amount (TZS)</th><th class="text-end">Customer fee</th><th class="text-end">NMB 60%</th><th class="text-end">Craft settlement 40%</th><th class="text-end">Craft share 20%</th><th class="text-end pe-3">Client share 80%</th></tr></thead>
            <tbody>@foreach($rows as $band)
                @php($craftSettlement=(float)$band->transaction_fee-(float)$band->nmb_share)
                @php($craftShare=$craftSettlement-(float)$band->client_share)
                <tr><td class="ps-3">{{ number_format((float)$band->minimum_amount,2) }} – {{ is_null($band->maximum_amount) ? 'and above' : number_format((float)$band->maximum_amount,2) }}</td><td class="text-end">{{ number_format((float)$band->transaction_fee,2) }}</td><td class="text-end">{{ number_format((float)$band->nmb_share,2) }}</td><td class="text-end">{{ number_format($craftSettlement,2) }}</td><td class="text-end">{{ number_format($craftShare,2) }}</td><td class="text-end pe-3">{{ number_format((float)$band->client_share,2) }}</td></tr>
            @endforeach</tbody>
        </table></div>
    </section>
@empty
    <div class="panel p-5 text-center"><i class="bi bi-table fs-2 text-muted d-block mb-2"></i><div class="fw-semibold">No reference bands are seeded yet</div><div class="small-muted mt-1">Run the migration and `php artisan db:seed --class="Database\Seeders\ReferenceChargeBracketSeeder"`.</div></div>
@endforelse

<div class="small-muted">Craft settlement equals customer fee minus NMB share; Craft share equals Craft settlement minus client share. The breakdown is reference information and does not change the gateway’s fee configuration.</div>
@endsection
