@extends('layouts.client')
@section('title', 'Invoice details')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h4 fw-bold mb-1">Invoice {{ $invoice->invoice_number }}</h1><div class="small-muted">Submitted invoice details and payment status.</div></div>
    <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" href="{{ route('client.submitted-invoices.index') }}"><i class="bi bi-arrow-left me-1"></i>Back to invoices</a><a class="btn btn-primary" href="{{ route('client.submitted-invoices.attachment', $invoice) }}"><i class="bi bi-download me-1"></i>Download attachment</a><form method="POST" action="{{ route('client.submitted-invoices.destroy', $invoice) }}" data-confirm="Delete invoice {{ $invoice->invoice_number }}? This cannot be undone." data-confirm-title="Delete invoice" data-confirm-button="Delete" data-confirm-icon="warning" data-confirm-color="#dc3545">@csrf @method('DELETE')<button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Delete invoice</button></form></div>
</div>
<div class="row g-3">
    <div class="col-lg-7"><section class="panel p-3 h-100"><h2 class="h6 fw-bold mb-3">Invoice information</h2><dl class="row mb-0">
        <dt class="col-sm-4">Invoice number</dt><dd class="col-sm-8">{{ $invoice->invoice_number }}</dd>
        <dt class="col-sm-4">Supplier / Biller</dt><dd class="col-sm-8">{{ $invoice->supplier_name }}</dd>
        <dt class="col-sm-4">Invoice date</dt><dd class="col-sm-8">{{ $invoice->issued_at->format('d M Y') }}</dd>
        <dt class="col-sm-4">Due date</dt><dd class="col-sm-8">{{ $invoice->due_at?->format('d M Y') ?? '—' }}</dd>
        <dt class="col-sm-4">Amount</dt><dd class="col-sm-8 fw-semibold">{{ $invoice->currency }} {{ number_format((float)$invoice->amount, 2) }}</dd>
        <dt class="col-sm-4">Notes</dt><dd class="col-sm-8">{{ $invoice->description ?: '—' }}</dd>
        <dt class="col-sm-4">Attachment</dt><dd class="col-sm-8">{{ $invoice->attachment_name }}</dd>
    </dl></section></div>
    <div class="col-lg-5"><section class="panel p-3 h-100"><h2 class="h6 fw-bold mb-3">Review and payment</h2><div class="mb-3"><div class="small-muted mb-1">Status</div><span class="badge {{ $invoice->status==='paid'?'text-bg-success':($invoice->status==='unpaid'?'text-bg-danger':'text-bg-warning') }}">{{ $invoice->status==='paid'?'Paid':($invoice->status==='unpaid'?'Not paid':'Submitted') }}</span></div>
        @if($invoice->status==='paid')<dl class="row mb-0"><dt class="col-sm-5">Paid at</dt><dd class="col-sm-7">{{ $invoice->paid_at?->format('d M Y H:i') ?? '—' }}</dd><dt class="col-sm-5">Payment reference</dt><dd class="col-sm-7">{{ $invoice->payment_reference ?: '—' }}</dd><dt class="col-sm-5">Payment notes</dt><dd class="col-sm-7">{{ $invoice->payment_notes ?: '—' }}</dd></dl>
        @elseif($invoice->status==='unpaid')<div class="small-muted">Craft reviewed this invoice and marked it as not paid.</div>@else<div class="small-muted">Craft has not confirmed payment yet.</div>@endif
    </section></div>
</div>
@endsection
