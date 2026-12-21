@extends('layouts.client')
@section('title', 'Invoices')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h4 fw-bold mb-1">Invoices</h1><div class="small-muted">Submit invoices for Craft to review and confirm payment.</div></div>
    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#submitInvoiceModal"><i class="bi bi-plus-lg me-1"></i>Submit invoice</button>
</div>
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="metric"><div class="metric-label">All submitted invoices</div><div class="metric-value">{{ number_format($stats['total']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="metric-label">Awaiting review</div><div class="metric-value">{{ number_format($stats['submitted']) }}</div><div class="small-muted mt-1">TZS {{ number_format($stats['submitted_amount'], 2) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="metric-label">Paid invoices</div><div class="metric-value">{{ number_format($stats['paid']) }}</div><div class="small-muted mt-1">TZS {{ number_format($stats['paid_amount'], 2) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="metric-label">Not paid</div><div class="metric-value">{{ number_format($stats['unpaid']) }}</div><div class="small-muted mt-1">TZS {{ number_format($stats['unpaid_amount'], 2) }}</div></div></div>
</div>
<div class="modal fade" id="submitInvoiceModal" tabindex="-1" aria-labelledby="submitInvoiceModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <form method="POST" action="{{ route('client.submitted-invoices.store') }}" enctype="multipart/form-data">@csrf
      <div class="modal-header"><div><h2 class="modal-title fs-5 fw-bold" id="submitInvoiceModalLabel">Submit an invoice</h2><div class="small-muted">Supplier / Biller: {{ auth('client')->user()->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body"><div class="row g-3">
        <div class="col-12"><label class="form-label" for="invoice_number">Invoice number <span class="text-danger">*</span></label><input class="form-control" id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}" maxlength="100" placeholder="e.g. INV-2026-001" required></div>
        <div class="col-sm-6"><label class="form-label" for="issued_at">Invoice date <span class="text-danger">*</span></label><input class="form-control" id="issued_at" type="date" name="issued_at" value="{{ old('issued_at') }}" max="{{ now()->toDateString() }}" required></div>
        <div class="col-sm-6"><label class="form-label" for="due_at">Due date</label><input class="form-control" id="due_at" type="date" name="due_at" value="{{ old('due_at') }}"></div>
        <div class="col-sm-8"><label class="form-label" for="amount">Amount <span class="text-danger">*</span></label><input class="form-control" id="amount" type="number" name="amount" value="{{ old('amount') }}" min="0.01" step="0.01" placeholder="e.g. 125000.00" required></div>
        <div class="col-sm-4"><label class="form-label" for="currency">Currency <span class="text-danger">*</span></label><input class="form-control text-uppercase" id="currency" name="currency" value="{{ old('currency', 'TZS') }}" minlength="3" maxlength="3" pattern="[A-Za-z]{3}" placeholder="TZS" required></div>
        <div class="col-12"><label class="form-label" for="invoice_file">Invoice attachment <span class="text-danger">*</span></label><input class="form-control" id="invoice_file" type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required><div class="form-text">Attach a PDF, JPG, PNG, DOC or DOCX file (up to 5 MB).</div></div>
        <div class="col-12"><label class="form-label" for="description">Notes <span class="text-muted fw-normal">(optional)</span></label><textarea class="form-control" id="description" name="description" rows="3" maxlength="2000" placeholder="Add any details Craft should know about this invoice.">{{ old('description') }}</textarea></div>
      </div></div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Submit invoice</button></div>
    </form>
  </div></div>
</div>
<section class="panel p-3">
    <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 fw-bold mb-0">Submitted invoices</h2><span class="small-muted">{{ $invoices->total() }} total</span></div>
    <form method="GET" action="{{ route('client.submitted-invoices.index') }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-4"><label class="form-label small" for="invoice-search">Search invoice or supplier</label><input class="form-control" id="invoice-search" name="search" value="{{ $search }}" placeholder="Invoice number or supplier"></div>
        <div class="col-sm-6 col-md-2"><label class="form-label small" for="invoice-status">Status</label><select class="form-select" id="invoice-status" name="status"><option value="all" @selected($status==='all')>All statuses</option><option value="submitted" @selected($status==='submitted')>Submitted</option><option value="paid" @selected($status==='paid')>Paid</option><option value="unpaid" @selected($status==='unpaid')>Not paid</option></select></div>
        <div class="col-sm-6 col-md-2"><label class="form-label small" for="invoice-from">Invoice date from</label><input class="form-control" id="invoice-from" type="date" name="fromDate" value="{{ $filters['fromDate']??'' }}"></div>
        <div class="col-sm-6 col-md-2"><label class="form-label small" for="invoice-to">Invoice date to</label><input class="form-control" id="invoice-to" type="date" name="toDate" value="{{ $filters['toDate']??'' }}"></div>
        <div class="col-auto d-flex gap-2"><button class="btn btn-primary">Filter</button><a class="btn btn-outline-secondary" href="{{ route('client.submitted-invoices.index') }}">Reset</a></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Invoice</th><th>Supplier</th><th>Invoice date</th><th>Due date</th><th class="text-end">Amount</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead><tbody>
    @forelse($invoices as $invoice)
        <tr><td class="fw-semibold">{{ $invoice->invoice_number }}<div class="small-muted">{{ $invoice->attachment_name }}</div></td><td>{{ $invoice->supplier_name }}</td><td>{{ $invoice->issued_at->format('d M Y') }}</td><td>{{ $invoice->due_at?->format('d M Y') ?? '—' }}</td><td class="text-end text-nowrap">{{ $invoice->currency }} {{ number_format((float)$invoice->amount, 2) }}</td><td><span class="badge {{ $invoice->status === 'paid' ? 'text-bg-success' : ($invoice->status === 'unpaid' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $invoice->status === 'paid' ? 'Paid' : ($invoice->status === 'unpaid' ? 'Not paid' : 'Submitted') }}</span></td><td>@if($invoice->status==='paid'){{ $invoice->paid_at?->format('d M Y') }}<div class="small-muted">{{ $invoice->payment_reference }}</div>@else—@endif</td><td class="text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="{{ route('client.submitted-invoices.show', $invoice) }}" title="View invoice"><i class="bi bi-eye"></i></a>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('client.submitted-invoices.attachment', $invoice) }}" title="Download attachment"><i class="bi bi-download"></i></a>
            @if($invoice->status==='submitted' && !$invoice->confirmed_at)
                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#editInvoice{{ $invoice->id }}" title="Edit invoice"><i class="bi bi-pencil"></i></button>
            @endif
            <form method="POST" action="{{ route('client.submitted-invoices.destroy', $invoice) }}" class="d-inline" data-confirm="Delete invoice {{ $invoice->invoice_number }}? This cannot be undone." data-confirm-title="Delete invoice" data-confirm-button="Delete">@csrf
                @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete invoice" aria-label="Delete invoice"><i class="bi bi-trash"></i></button>
            </form>
        </td></tr>
    @empty<tr><td colspan="8" class="text-center text-secondary py-4">You have not submitted any invoices yet.</td></tr>@endforelse
    </tbody></table></div>
    @foreach($invoices as $invoice)
        @if($invoice->status==='submitted' && !$invoice->confirmed_at)
        <div class="modal fade" id="editInvoice{{ $invoice->id }}" tabindex="-1" aria-labelledby="editInvoiceLabel{{ $invoice->id }}" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <form method="POST" action="{{ route('client.submitted-invoices.update', $invoice) }}" enctype="multipart/form-data">@csrf @method('PUT')<input type="hidden" name="edit_invoice_id" value="{{ $invoice->id }}">
                <div class="modal-header"><div><h2 class="modal-title fs-5 fw-bold" id="editInvoiceLabel{{ $invoice->id }}">Edit invoice {{ $invoice->invoice_number }}</h2><div class="small-muted">Supplier / Biller: {{ auth('client')->user()->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-12"><label class="form-label" for="edit_invoice_number_{{ $invoice->id }}">Invoice number <span class="text-danger">*</span></label><input class="form-control" id="edit_invoice_number_{{ $invoice->id }}" name="invoice_number" value="{{ old('edit_invoice_id') == $invoice->id ? old('invoice_number') : $invoice->invoice_number }}" maxlength="100" placeholder="e.g. INV-2026-001" required></div>
                    <div class="col-sm-6"><label class="form-label" for="edit_issued_at_{{ $invoice->id }}">Invoice date <span class="text-danger">*</span></label><input class="form-control" id="edit_issued_at_{{ $invoice->id }}" type="date" name="issued_at" value="{{ old('edit_invoice_id') == $invoice->id ? old('issued_at') : $invoice->issued_at->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
                    <div class="col-sm-6"><label class="form-label" for="edit_due_at_{{ $invoice->id }}">Due date</label><input class="form-control" id="edit_due_at_{{ $invoice->id }}" type="date" name="due_at" value="{{ old('edit_invoice_id') == $invoice->id ? old('due_at') : $invoice->due_at?->toDateString() }}"></div>
                    <div class="col-sm-8"><label class="form-label" for="edit_amount_{{ $invoice->id }}">Amount <span class="text-danger">*</span></label><input class="form-control" id="edit_amount_{{ $invoice->id }}" type="number" name="amount" value="{{ old('edit_invoice_id') == $invoice->id ? old('amount') : $invoice->amount }}" min="0.01" step="0.01" placeholder="e.g. 125000.00" required></div>
                    <div class="col-sm-4"><label class="form-label" for="edit_currency_{{ $invoice->id }}">Currency <span class="text-danger">*</span></label><input class="form-control text-uppercase" id="edit_currency_{{ $invoice->id }}" name="currency" value="{{ old('edit_invoice_id') == $invoice->id ? old('currency') : $invoice->currency }}" minlength="3" maxlength="3" pattern="[A-Za-z]{3}" placeholder="TZS" required></div>
                    <div class="col-12"><label class="form-label" for="edit_file_{{ $invoice->id }}">Replace attachment <span class="text-muted fw-normal">(optional)</span></label><input class="form-control" id="edit_file_{{ $invoice->id }}" type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"><div class="form-text">Current: {{ $invoice->attachment_name }}. New file must be PDF, JPG, PNG, DOC or DOCX up to 5 MB.</div></div>
                    <div class="col-12"><label class="form-label" for="edit_description_{{ $invoice->id }}">Notes <span class="text-muted fw-normal">(optional)</span></label><textarea class="form-control" id="edit_description_{{ $invoice->id }}" name="description" rows="3" maxlength="2000" placeholder="Add any details Craft should know about this invoice.">{{ old('edit_invoice_id') == $invoice->id ? old('description') : $invoice->description }}</textarea></div>
                </div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save changes</button></div>
            </form>
        </div></div></div>
        @endif
    @endforeach
    <div class="mt-3">{{ $invoices->links() }}</div>
</section>
@endsection
@if($errors->any())
    @push('scripts')<script>document.addEventListener('DOMContentLoaded',()=>{const editId=@json(old('edit_invoice_id'));const modal=editId?document.getElementById('editInvoice'+editId):document.getElementById('submitInvoiceModal');if(modal)bootstrap.Modal.getOrCreateInstance(modal).show();});</script>@endpush
@endif
