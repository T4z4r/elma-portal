@extends('layouts.app')
@section('title','Create billing')
@section('heading','Create billing')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h2 class="h5 fw-bold mb-1">New client billing</h2><div class="small-muted">Choose a client and billing period to create and review a statement.</div></div>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('billing.index') }}"><i class="bi bi-arrow-left me-1"></i>Back to Billings</a>
</div>

<section class="panel p-3 p-lg-4">
    <form method="POST" action="{{ route('billing.runs.store') }}" class="row g-3 align-items-end">@csrf
        <div class="col-md-5"><label class="form-label" for="billing-client-id">Client ID</label><input class="form-control" id="billing-client-id" name="clientId" required value="{{ old('clientId',$clientId) }}" placeholder="e.g. CL001"></div>
        <div class="col-md-3"><label class="form-label" for="billing-period-type">Billing frequency</label><select class="form-select" id="billing-period-type" name="periodType" required><option value="daily" @selected(old('periodType',$periodType)==='daily')>Daily</option><option value="weekly" @selected(old('periodType',$periodType)==='weekly')>Weekly</option><option value="monthly" @selected(old('periodType',$periodType)==='monthly')>Monthly</option><option value="quarterly" @selected(old('periodType',$periodType)==='quarterly')>Quarterly</option><option value="annually" @selected(old('periodType',$periodType)==='annually')>Annually</option></select></div>
        <div class="col-md-4"><label class="form-label" for="billing-period">Period</label><input class="form-control" id="billing-period" name="period" type="month" required value="{{ old('period',$period) }}"><div class="form-text" id="billing-period-help">Current month includes transactions through today.</div></div>
        <div class="col-12 d-flex justify-content-end gap-2 mt-4"><a class="btn btn-outline-secondary" href="{{ route('billing.index') }}">Cancel</a><button class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Create billing</button></div>
    </form>
</section>
@endsection

@push('scripts')
<script>
    const billingType = document.getElementById('billing-period-type');
    const billingPeriod = document.getElementById('billing-period');
    const billingPeriodHelp = document.getElementById('billing-period-help');
    const periodInputs = {
        daily: { type: 'date', value: '{{ now()->toDateString() }}', max: '{{ now()->toDateString() }}', help: 'Select any date up to today.' },
        weekly: { type: 'week', value: '{{ now()->format('o-\\WW') }}', max: '{{ now()->format('o-\\WW') }}', help: 'Select an ISO week; the current week includes transactions through today.' },
        monthly: { type: 'month', value: '{{ now()->format('Y-m') }}', max: '{{ now()->format('Y-m') }}', help: 'Current month includes transactions through today.' },
        quarterly: { type: 'text', placeholder: '2026-Q1', value: '{{ now()->format('Y') }}-Q{{ now()->quarter }}', help: 'Enter a quarter, for example 2026-Q1.' },
        annually: { type: 'number', min: '2000', max: '{{ now()->year }}', value: '{{ now()->year }}', help: 'Enter a year up to {{ now()->year }}.' }
    };
    function updateBillingPeriodInput(resetValue = true) {
        const config = periodInputs[billingType.value];
        billingPeriod.type = config.type;
        if (resetValue) billingPeriod.value = config.value;
        billingPeriod.max = config.max || '';
        billingPeriod.min = config.min || '';
        billingPeriod.placeholder = config.placeholder || '';
        billingPeriodHelp.textContent = config.help;
    }
    billingType.addEventListener('change', () => updateBillingPeriodInput());
    updateBillingPeriodInput(false);
</script>
@endpush
