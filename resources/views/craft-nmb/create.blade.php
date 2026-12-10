@extends('layouts.app')
@section('title','Create NMB invoice')
@section('heading','Create NMB invoice')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h2 class="h4 fw-bold mb-1">Create Craft-to-NMB invoice</h2><div class="small-muted">The invoice includes verified successful GEPG and LUKU transactions for the selected period.</div></div><a class="btn btn-outline-secondary btn-sm" href="{{ route('craft-nmb.index',['periodType'=>$periodType,'period'=>$period]) }}"><i class="bi bi-arrow-left me-1"></i>Back to Craft to NMB</a></div>
@if($existingInvoice)<div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2"><span>An invoice already exists for {{ $periodLabel }}.</span><a class="btn btn-primary btn-sm" href="{{ route('craft-nmb.invoices.show',$existingInvoice) }}">View existing invoice</a></div>@else
<section class="panel p-3 p-lg-4">
    <div class="row g-3 mb-4"><div class="col-sm-4"><div class="small-muted">Invoice from</div><div class="fw-semibold">Craft Silicon</div></div><div class="col-sm-4"><div class="small-muted">Invoice to</div><div class="fw-semibold">NMB Bank Plc</div></div><div class="col-sm-4"><div class="small-muted">Transaction period</div><div class="fw-semibold">{{ $periodLabel }} · {{ $start->format('d M Y') }}–{{ $end->format('d M Y') }}</div></div></div>
    <div class="alert alert-light border small">Invoice amounts use the Craft settlement payable by NMB in the published GEPG/LUKU fee schedule, and include successful transactions only. Client and NMB fee allocations remain itemized in the transaction detail.</div>
    <form method="POST" action="{{ route('craft-nmb.invoices.store') }}" class="row g-3 align-items-end">@csrf
        <div class="col-md-4"><label class="form-label" for="periodType">Billing frequency</label><select class="form-select" name="periodType" id="periodType" required><option value="daily" @selected($periodType==='daily')>Daily</option><option value="weekly" @selected($periodType==='weekly')>Weekly</option><option value="monthly" @selected($periodType==='monthly')>Monthly</option><option value="quarterly" @selected($periodType==='quarterly')>Quarterly</option><option value="annually" @selected($periodType==='annually')>Annually</option></select></div>
        <div class="col-md-4"><label class="form-label" for="period">Period value</label><input class="form-control" id="period" name="period" value="{{ $period }}" required></div>
        <div class="col-md-4"><label class="form-label w-100 d-flex flex-wrap justify-content-between gap-1" for="taxRate"><span>Tax rate (%)</span><span class="small text-muted fw-normal">Enter 0 if tax does not apply</span></label><input class="form-control" id="taxRate" name="taxRate" type="number" min="0" max="100" step="0.01" value="{{ old('taxRate', '0') }}"></div>
        <div class="col-12 d-flex justify-content-end gap-2 mt-3"><a class="btn btn-outline-secondary" href="{{ route('craft-nmb.index') }}">Cancel</a><button class="btn btn-primary"><i class="bi bi-file-earmark-plus me-1"></i>Generate invoice</button></div>
    </form>
</section>
@endif
@endsection
@push('scripts')
<script>
(() => {
    const type = document.getElementById('periodType');
    const value = document.getElementById('period');
    const current = {
        daily: ['date', '{{ now()->toDateString() }}'],
        weekly: ['week', '{{ now()->format('o-\\WW') }}'],
        monthly: ['month', '{{ now()->format('Y-m') }}'],
        quarterly: ['text', '{{ now()->format('Y') }}-Q{{ now()->quarter }}'],
        annually: ['number', '{{ now()->year }}']
    };
    type.addEventListener('change', () => { value.type = current[type.value][0]; value.value = current[type.value][1]; value.placeholder = type.value === 'quarterly' ? '2026-Q1' : ''; });
    value.type = current[type.value][0];
})();
</script>
@endpush
