@extends('layouts.app')
@section('title','Craft to NMB')
@section('heading','Craft to NMB')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h2 class="h4 fw-bold mb-1">Craft to NMB</h2><div class="small-muted">Review GEPG and LUKU transactions, then invoice NMB for Craft’s share.</div></div>
    @if($currentInvoice)<a class="btn btn-primary" href="{{ route('craft-nmb.invoices.show',$currentInvoice) }}"><i class="bi bi-receipt me-1"></i>View period invoice</a>@else<a class="btn btn-primary" href="{{ route('craft-nmb.invoices.create',['periodType'=>$periodType,'period'=>$period]) }}"><i class="bi bi-file-earmark-plus me-1"></i>Create NMB invoice</a>@endif
</div>

<section class="panel p-3 mb-3">
    <form method="GET" action="{{ route('craft-nmb.index') }}" class="row g-2 align-items-end">
        <div class="col-sm-6 col-lg-2"><label class="form-label small" for="periodType">Period</label><select class="form-select" name="periodType" id="periodType"><option value="daily" @selected($periodType==='daily')>Daily</option><option value="weekly" @selected($periodType==='weekly')>Weekly</option><option value="monthly" @selected($periodType==='monthly')>Monthly</option><option value="quarterly" @selected($periodType==='quarterly')>Quarterly</option><option value="annually" @selected($periodType==='annually')>Annually</option></select></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label small" for="period">Period value</label><input class="form-control" id="period" name="period" value="{{ $period }}" required></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label small" for="service">Service</label><select class="form-select" id="service" name="service"><option value="ALL" @selected($service==='ALL')>All services</option><option value="GEPG" @selected($service==='GEPG')>GEPG</option><option value="LUKU" @selected($service==='LUKU')>LUKU</option></select></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label small" for="status">Status</label><select class="form-select" id="status" name="status"><option value="ALL" @selected($status==='ALL')>All statuses</option>@foreach(['SUCCESS','PENDING','ACCEPTED','FAILED','REVERSED'] as $option)<option value="{{ $option }}" @selected($status===$option)>{{ ucfirst(strtolower($option)) }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Filter</button></div>
    </form>
    <div class="small-muted mt-2">{{ $periodLabel }} · {{ $start->format('d M Y') }} to {{ $end->format('d M Y') }}@if($periodType==='monthly' && $period===now()->format('Y-m')) · Includes transactions through today @endif</div>
</section>

@if($error)<div class="alert alert-warning">{{ $error }}</div>@endif
<ul class="nav portal-tabs nmb-portal-tabs" id="nmbSections" role="tablist" aria-label="NMB billing sections">
    <li class="nav-item" role="presentation"><button class="nav-link {{ request('section')==='invoices'?'':'active' }}" id="nmb-transactions-tab" data-bs-toggle="tab" data-bs-target="#nmb-transactions-pane" type="button" role="tab" aria-controls="nmb-transactions-pane" aria-selected="{{ request('section')==='invoices'?'false':'true' }}"><span class="tab-icon"><i class="bi bi-arrow-left-right"></i></span><span>Transactions</span></button></li>
    <li class="nav-item" role="presentation"><button class="nav-link {{ request('section')==='invoices'?'active':'' }}" id="nmb-invoices-tab" data-bs-toggle="tab" data-bs-target="#nmb-invoices-pane" type="button" role="tab" aria-controls="nmb-invoices-pane" aria-selected="{{ request('section')==='invoices'?'true':'false' }}"><span class="tab-icon"><i class="bi bi-receipt"></i></span><span>Invoices</span><span class="badge text-bg-light border ms-1">{{ number_format($invoices->total()) }}</span></button></li>
</ul>
<div class="tab-content" id="nmbSectionsContent">
<div class="tab-pane fade {{ request('section')==='invoices'?'':'show active' }}" id="nmb-transactions-pane" role="tabpanel" aria-labelledby="nmb-transactions-tab" tabindex="0">
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="metric"><div class="label">Matching transactions</div><div class="value mt-2">{{ number_format($totalRecords) }}</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric"><div class="label">Service scope</div><div class="value mt-2">{{ $service==='ALL'?'GEPG + LUKU':$service }}</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric"><div class="label">Period</div><div class="value mt-2 fs-5">{{ $periodLabel }}</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric"><div class="label">Invoice amount basis</div><div class="value mt-2 fs-6">Successful Craft settlement</div></div></div>
</div>
<section class="panel p-3 mb-4" id="craft-nmb-transactions">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h3 class="h6 fw-bold mb-1">Craft transaction activity</h3><div class="small-muted">{{ number_format($totalRecords) }} matching transactions · page {{ $page }} of {{ $lastPage }}</div></div><a class="btn btn-outline-primary btn-sm" href="{{ route('craft-nmb.invoices.create',['periodType'=>$periodType,'period'=>$period]) }}"><i class="bi bi-file-earmark-plus me-1"></i>Invoice this period</a></div>
    @if($transactions)
        @include('transactions._table',['payments'=>$transactions,'referenceBreakdowns'=>$breakdowns])
        <div class="d-flex justify-content-end gap-2 mt-3">@if($previousUrl)<a class="btn btn-outline-secondary btn-sm" href="{{ $previousUrl }}">Previous</a>@endif @if($nextUrl)<a class="btn btn-primary btn-sm" href="{{ $nextUrl }}">Next</a>@endif</div>
    @else
        <div class="text-center text-secondary py-4">No transactions match this period and filter.</div>
    @endif
</section>
</div>
<div class="tab-pane fade {{ request('section')==='invoices'?'show active':'' }}" id="nmb-invoices-pane" role="tabpanel" aria-labelledby="nmb-invoices-tab" tabindex="0">
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">Saved invoices</div><div class="value mt-2">{{ number_format($invoiceStats['count']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">Craft settlement</div><div class="value mt-2 fs-5">TZS {{ number_format($invoiceStats['settlement'], 2) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">Total tax</div><div class="value mt-2 fs-5">TZS {{ number_format($invoiceStats['tax'], 2) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">Total amount due</div><div class="value mt-2 fs-5">TZS {{ number_format($invoiceStats['payable'], 2) }}</div></div></div>
</div>
<section class="panel p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h3 class="h6 fw-bold mb-1">Previous Craft-to-NMB invoices</h3><div class="small-muted">Saved invoice snapshots for completed periods.</div></div><span class="badge text-bg-light border">{{ number_format($invoices->total()) }} invoices</span></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Invoice</th><th>Period</th><th>Issued</th><th class="text-end">Successful transactions</th><th class="text-end">Craft settlement</th><th class="text-end">Tax</th><th class="text-end">Amount due</th><th class="text-end">Actions</th></tr></thead><tbody>
    @forelse($invoices as $invoice)<tr><td class="fw-semibold">{{ $invoice->invoice_number }}</td><td>{{ $invoice->period_label }}</td><td>{{ $invoice->created_at->format('d M Y') }}</td><td class="text-end">{{ number_format((int)($invoice->statement['successfulTransactions']??0)) }}</td><td class="text-end">TZS {{ number_format((float)($invoice->statement['subtotal']??0),2) }}</td><td class="text-end">TZS {{ number_format((float)($invoice->statement['taxAmount']??0),2) }}</td><td class="text-end fw-semibold">TZS {{ number_format((float)($invoice->statement['netPayable']??0),2) }}</td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('craft-nmb.invoices.show',$invoice) }}" title="View invoice"><i class="bi bi-eye"></i></a> <a class="btn btn-sm btn-outline-secondary" href="{{ route('invoice-register.edit',['craft-nmb',$invoice->id]) }}" title="Edit invoice"><i class="bi bi-pencil"></i></a> <form method="POST" action="{{ route('invoice-register.destroy',['craft-nmb',$invoice->id]) }}" class="d-inline" data-confirm="Delete invoice {{ $invoice->invoice_number }}? This cannot be undone." data-confirm-title="Delete NMB invoice" data-confirm-button="Delete" data-confirm-icon="warning" data-confirm-color="#dc3545">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete invoice"><i class="bi bi-trash"></i></button></form></td></tr>
    @empty<tr><td colspan="8" class="text-center text-secondary py-4">No Craft-to-NMB invoices have been created yet.</td></tr>@endforelse
    </tbody></table></div>
    @if($invoices->hasPages())<div class="mt-3">{{ $invoices->links() }}</div>@endif
</section>
</div>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const type = document.getElementById('periodType');
    const value = document.getElementById('period');
    const current = {
        daily: ['date', '{{ now()->toDateString() }}', '{{ now()->toDateString() }}'],
        weekly: ['week', '{{ now()->format('o-\\WW') }}', '{{ now()->format('o-\\WW') }}'],
        monthly: ['month', '{{ now()->format('Y-m') }}', '{{ now()->format('Y-m') }}'],
        quarterly: ['text', '{{ now()->format('Y') }}-Q{{ now()->quarter }}', ''],
        annually: ['number', '{{ now()->year }}', '{{ now()->year }}']
    };
    const apply = reset => {
        const [inputType, initial, maximum] = current[type.value];
        value.type = inputType;
        if (reset) value.value = initial;
        value.max = maximum;
        value.placeholder = type.value === 'quarterly' ? '2026-Q1' : '';
    };
    type.addEventListener('change', () => apply(true));
    apply(false);
})();
</script>
@endpush
@push('styles')
<style>
    .nmb-portal-tabs{display:flex;gap:7px;flex-wrap:wrap;border:0;margin-bottom:18px}
    .nmb-portal-tabs .nav-item{margin:0}
    .nmb-portal-tabs .nav-link{display:flex;align-items:center;gap:9px;padding:10px 16px;border:1px solid #d6d9dc;border-radius:5px;background:#f4f5f6;color:#545c63;font-size:.83rem;font-weight:650}
    .nmb-portal-tabs .nav-link:hover{background:#fff;border-color:#efb35f;color:#333}
    .nmb-portal-tabs .nav-link.active{background:#fff7eb;border-color:#f0a137;color:#74480b;box-shadow:inset 0 -3px 0 #f0a137}
    .nmb-portal-tabs .tab-icon{width:27px;height:27px;display:grid;place-items:center;background:#fff;border:1px solid #e5e7e9;border-radius:4px;color:#70777c}
    .nmb-portal-tabs .nav-link.active .tab-icon{background:#f0a137;border-color:#f0a137;color:#fff}
</style>
@endpush
