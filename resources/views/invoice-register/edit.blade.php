@extends('layouts.app')
@section('title','Edit '.$invoice->invoice_number)
@section('heading','Edit invoice')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h2 class="h4 fw-bold mb-1">Edit invoice</h2><div class="small-muted">{{ $invoice->invoice_number }} · {{ $type==='client'?'Client '.$invoice->client_id:$invoice->period_label }}</div></div><div class="d-flex gap-2"><a class="btn btn-outline-success btn-sm" href="{{ route('invoice-register.download',[$type,$invoice->id]) }}"><i class="bi bi-download me-1"></i>Download PDF</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('invoice-register.index') }}"><i class="bi bi-arrow-left me-1"></i>Back to register</a></div></div>
<section class="panel p-3 p-lg-4">
@if($type==='client')
    @php($billedTo=$invoice->statement['billedTo']??[])
    <div class="mb-3"><div class="section-title">Billed-to details</div><div class="small-muted">Transaction totals and the financial snapshot remain unchanged.</div></div>
    <form method="POST" action="{{ route('invoice-register.update',[$type,$invoice->id]) }}" class="row g-3">@csrf @method('PUT')
        <div class="col-md-6"><label class="form-label" for="billedToName">Name</label><input class="form-control" id="billedToName" name="billedToName" maxlength="150" required value="{{ old('billedToName',$billedTo['name']??'') }}"></div>
        <div class="col-md-6"><label class="form-label" for="billedToEmail">Email</label><input class="form-control" type="email" id="billedToEmail" name="billedToEmail" maxlength="255" value="{{ old('billedToEmail',$billedTo['email']??'') }}"></div>
        <div class="col-md-6"><label class="form-label" for="billedToPhone">Phone</label><input class="form-control" id="billedToPhone" name="billedToPhone" maxlength="60" value="{{ old('billedToPhone',$billedTo['phone']??'') }}"></div>
        <div class="col-md-6"><label class="form-label" for="billedToAddress">Address</label><textarea class="form-control" id="billedToAddress" name="billedToAddress" rows="2" maxlength="1000">{{ old('billedToAddress',$billedTo['address']??'') }}</textarea></div>
        <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save changes</button></div>
    </form>
@else
    <div class="mb-3"><div class="section-title">Tax details</div><div class="small-muted">Edit the tax rate; the transaction snapshot and Craft settlement subtotal are unchanged.</div></div>
    <div class="row g-3 mb-3"><div class="col-md-4"><div class="small-muted">Period</div><div class="fw-semibold">{{ $invoice->period_label }}</div></div><div class="col-md-4"><div class="small-muted">Successful transactions</div><div class="fw-semibold">{{ number_format((int)($invoice->statement['successfulTransactions']??0)) }}</div></div><div class="col-md-4"><div class="small-muted">Craft settlement subtotal</div><div class="fw-semibold">TZS {{ number_format((float)($invoice->statement['subtotal']??0),2) }}</div></div></div>
    <form method="POST" action="{{ route('invoice-register.update',[$type,$invoice->id]) }}" class="row g-3 align-items-end">@csrf @method('PUT')
        <div class="col-md-5"><label class="form-label w-100 d-flex flex-wrap justify-content-between gap-1" for="taxRate"><span>Tax rate (%)</span><span class="small text-muted fw-normal">Enter 0 if tax does not apply</span></label><input class="form-control" id="taxRate" name="taxRate" type="number" min="0" max="100" step="0.01" required value="{{ old('taxRate', $invoice->statement['taxRate'] ?? '0') }}"></div>
        <div class="col-md-5"><div class="small-muted">Current amount due</div><div class="fw-bold">TZS {{ number_format((float)($invoice->statement['netPayable']??0),2) }}</div></div><div class="col-12 d-flex justify-content-end"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save changes</button></div>
    </form>
@endif
</section>
@endsection
