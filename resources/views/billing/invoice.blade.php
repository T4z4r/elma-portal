@extends('layouts.app')
@section('title','Invoice '.$invoice->invoice_number)
@section('heading','Billing invoice')
@section('content')
@php($statement = $invoice->statement ?? [])
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <a class="btn btn-outline-secondary" href="{{ route('billing.index',['clientId'=>$invoice->client_id,'period'=>$invoice->period,'step'=>2]) }}"><i class="bi bi-arrow-left me-1"></i>Back to billing</a>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / Save PDF</button>
        @if(!($shared??false))
            <form method="POST" action="{{ route('billing.invoices.share',$invoice) }}" class="d-flex gap-2">@csrf<select class="form-select" name="expires_in" aria-label="Share link expiry"><option value="7">7 days</option><option value="1">1 day</option><option value="30">30 days</option></select><button class="btn btn-outline-primary"><i class="bi bi-share me-1"></i>Create share link</button></form>
        @endif
    </div>
</div>
@if(session('invoice_share_url'))<div class="alert alert-success no-print"><label for="invoice-share-url" class="form-label fw-semibold">Shareable invoice link</label><div class="input-group"><input id="invoice-share-url" class="form-control" readonly value="{{ session('invoice_share_url') }}"><button class="btn btn-outline-success" type="button" onclick="navigator.clipboard.writeText(document.getElementById('invoice-share-url').value).then(()=>this.textContent='Copied')">Copy link</button></div><div class="small mt-1">Anyone with this link can view the invoice until it expires. Creating another link replaces this one.</div></div>@endif
<article class="invoice-sheet bg-white border rounded p-4 p-lg-5">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4"><div><div class="text-uppercase text-primary fw-bold small">Elma Bank Portal</div><h2 class="mt-2 mb-1">Invoice</h2><div class="text-muted">Billing statement for {{ $invoice->period }}</div></div><div class="text-end"><div class="small text-muted">Invoice number</div><div class="fw-bold fs-5">{{ $invoice->invoice_number }}</div><div class="small text-muted mt-2">Generated {{ $invoice->created_at->format('d M Y') }}</div></div></div>
    <div class="row g-4 mb-4"><div class="col-sm-6"><div class="small text-muted">Bill to</div><div class="fw-semibold">Client {{ $invoice->client_id }}</div></div><div class="col-sm-6 text-sm-end"><div class="small text-muted">Statement status</div><span class="badge text-bg-light border">{{ $statement['billingStatus']??'—' }}</span></div></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Description</th><th class="text-end">Amount (TZS)</th></tr></thead><tbody>
        @foreach(['successfulTransactions'=>'Successful transactions','totalTransactionFees'=>'Total transaction fees','nmbShare'=>'NMB share','craftSettlement'=>'Craft settlement','craftShare'=>'Craft Silicon share','clientCommission'=>'Client commission','adjustments'=>'Adjustments','taxAmount'=>'Tax amount'] as $key=>$label)
            @if(array_key_exists($key,$statement))<tr><td>{{ $label }}@if($key==='successfulTransactions') <span class="text-muted">({{ $statement[$key] }})</span>@endif</td><td class="text-end">{{ $key==='successfulTransactions'?'—':number_format((float)$statement[$key],2) }}</td></tr>@endif
        @endforeach
    </tbody><tfoot><tr class="fs-5 fw-bold"><th>Net payable</th><th class="text-end">{{ number_format((float)($statement['netPayable']??0),2) }}</th></tr></tfoot></table></div>
    <div class="small text-muted border-top pt-3 mt-4">This invoice reflects the billing statement available when it was generated. Payment status: {{ $statement['paymentStatus']??'—' }}.</div>
</article>
@endsection
@push('styles')<style>@media print{.no-print,aside,.topbar,.page-titlebar{display:none!important}.main,.content-scroll{margin:0!important;padding:0!important;overflow:visible!important}.invoice-sheet{border:0!important;padding:0!important;max-width:none!important}}.invoice-sheet{max-width:960px;margin:auto;min-height:680px}</style>@endpush
