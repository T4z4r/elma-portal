@extends('layouts.client')
@section('title', 'Invoices')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h4 fw-bold mb-1">Invoices</h1><div class="small-muted">Submit supplier invoices for Craft to review and confirm payment.</div></div>
</div>
<section class="panel p-3 mb-3">
    <h2 class="h6 fw-bold mb-3">Submit an invoice</h2>
    <form method="POST" action="{{ route('client.submitted-invoices.store') }}" enctype="multipart/form-data" class="row g-3">@csrf
        <div class="col-md-4"><label class="form-label" for="invoice_number">Invoice number</label><input class="form-control" id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}" maxlength="100" required></div>
        <div class="col-md-4"><label class="form-label" for="supplier_name">Supplier / biller</label><input class="form-control" id="supplier_name" name="supplier_name" value="{{ old('supplier_name') }}" maxlength="200" required></div>
        <div class="col-md-2"><label class="form-label" for="issued_at">Invoice date</label><input class="form-control" id="issued_at" type="date" name="issued_at" value="{{ old('issued_at') }}" max="{{ now()->toDateString() }}" required></div>
        <div class="col-md-2"><label class="form-label" for="due_at">Due date</label><input class="form-control" id="due_at" type="date" name="due_at" value="{{ old('due_at') }}"></div>
        <div class="col-md-3"><label class="form-label" for="amount">Amount</label><input class="form-control" id="amount" type="number" name="amount" value="{{ old('amount') }}" min="0.01" step="0.01" required></div>
        <div class="col-md-2"><label class="form-label" for="currency">Currency</label><input class="form-control text-uppercase" id="currency" name="currency" value="{{ old('currency', 'TZS') }}" minlength="3" maxlength="3" pattern="[A-Za-z]{3}" required></div>
        <div class="col-md-7"><label class="form-label" for="invoice_file">Invoice attachment</label><input class="form-control" id="invoice_file" type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required><div class="form-text">PDF, JPG, PNG, DOC or DOCX, up to 10 MB.</div></div>
        <div class="col-12"><label class="form-label" for="description">Notes</label><textarea class="form-control" id="description" name="description" rows="2" maxlength="2000">{{ old('description') }}</textarea></div>
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Submit invoice</button></div>
    </form>
</section>
<section class="panel p-3">
    <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 fw-bold mb-0">Submitted invoices</h2><span class="small-muted">{{ $invoices->total() }} total</span></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Invoice</th><th>Supplier</th><th>Invoice date</th><th>Due date</th><th class="text-end">Amount</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>
    @forelse($invoices as $invoice)
        <tr><td class="fw-semibold">{{ $invoice->invoice_number }}<div class="small-muted">{{ $invoice->attachment_name }}</div></td><td>{{ $invoice->supplier_name }}</td><td>{{ $invoice->issued_at->format('d M Y') }}</td><td>{{ $invoice->due_at?->format('d M Y') ?? '—' }}</td><td class="text-end text-nowrap">{{ $invoice->currency }} {{ number_format((float)$invoice->amount, 2) }}</td><td><span class="badge {{ $invoice->status === 'paid' ? 'text-bg-success' : ($invoice->status === 'unpaid' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $invoice->status === 'paid' ? 'Paid' : ($invoice->status === 'unpaid' ? 'Not paid' : 'Submitted') }}</span></td><td>@if($invoice->status==='paid'){{ $invoice->paid_at?->format('d M Y') }}<div class="small-muted">{{ $invoice->payment_reference }}</div>@else—@endif</td><td><a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('client.submitted-invoices.attachment', $invoice) }}"><i class="bi bi-download me-1"></i>Attachment</a></td></tr>
    @empty<tr><td colspan="8" class="text-center text-secondary py-4">You have not submitted any invoices yet.</td></tr>@endforelse
    </tbody></table></div><div class="mt-3">{{ $invoices->links() }}</div>
</section>
@endsection
