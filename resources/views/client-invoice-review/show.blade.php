@extends('layouts.app')
@section('title', 'Review client invoice')
@section('heading', 'Review Client Invoice')
@section('content')
<div class="mb-3"><a href="{{ route('client-invoice-review.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>All client invoices</a></div>
<div class="row g-3">
    <div class="col-lg-7"><section class="panel p-3 h-100"><h2 class="h6 fw-bold mb-3">Invoice details</h2><dl class="row mb-3"><dt class="col-sm-4">Client</dt><dd class="col-sm-8">{{ $invoice->client_id }}</dd><dt class="col-sm-4">Invoice number</dt><dd class="col-sm-8">{{ $invoice->invoice_number }}</dd><dt class="col-sm-4">Supplier</dt><dd class="col-sm-8">{{ $invoice->supplier_name }}</dd><dt class="col-sm-4">Invoice date</dt><dd class="col-sm-8">{{ $invoice->issued_at->format('d M Y') }}</dd><dt class="col-sm-4">Due date</dt><dd class="col-sm-8">{{ $invoice->due_at?->format('d M Y') ?? '—' }}</dd><dt class="col-sm-4">Amount</dt><dd class="col-sm-8 fw-semibold">{{ $invoice->currency }} {{ number_format((float)$invoice->amount, 2) }}</dd><dt class="col-sm-4">Notes</dt><dd class="col-sm-8">{{ $invoice->description ?: '—' }}</dd><dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $invoice->status==='paid'?'Paid':($invoice->status==='unpaid'?'Not paid':'Submitted') }}</dd></dl><a class="btn btn-outline-primary" href="{{ route('client-invoice-review.attachment', $invoice) }}"><i class="bi bi-download me-1"></i>Download {{ $invoice->attachment_name }}</a></section></div>
    <div class="col-lg-5"><section class="panel p-3"><h2 class="h6 fw-bold mb-3">Confirm payment</h2>@if(!auth()->user()->can('billing.decide') && !(auth()->user()->is_admin && in_array(auth()->user()->role,['super_admin','finance_admin'],true)))<div class="alert alert-info mb-0">You can review and download this invoice. Finance authorization is required to change payment status.</div>@else
        <form method="POST" action="{{ route('client-invoice-review.status', $invoice) }}">@csrf @method('PATCH')
            <div class="mb-3"><label class="form-label" for="payment-status">Status</label><select class="form-select" id="payment-status" name="status" required><option value="paid" @selected($invoice->status==='paid')>Paid</option><option value="unpaid" @selected($invoice->status==='unpaid')>Not paid</option></select></div>
            <div class="mb-3"><label class="form-label" for="paid-at">Paid at</label><input class="form-control" type="datetime-local" id="paid-at" name="paid_at" value="{{ $invoice->paid_at?->format('Y-m-d\TH:i') }}"><div class="form-text">Select the payment date and time. Required when marking as paid.</div></div>
            <div class="mb-3"><label class="form-label" for="payment-reference">Payment reference</label><input class="form-control" id="payment-reference" name="payment_reference" value="{{ $invoice->payment_reference }}" maxlength="150" placeholder="e.g. bank transfer reference"><div class="form-text">Enter the transfer or receipt reference. Required when marking as paid.</div></div>
            <div class="mb-3"><label class="form-label" for="payment-notes">Payment notes</label><textarea class="form-control" id="payment-notes" name="payment_notes" rows="3" maxlength="2000" placeholder="Optional notes about the payment or review.">{{ $invoice->payment_notes }}</textarea></div>
            <button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Save payment status</button>
        </form>@endif
    </section></div>
</div>
@endsection
