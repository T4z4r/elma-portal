@extends('layouts.app')
@section('title', 'Client Invoices')
@section('heading', 'Client Invoices')
@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">All client invoices</div><div class="value mt-2">{{ number_format($stats['total']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">Awaiting review</div><div class="value mt-2">{{ number_format($stats['submitted']) }}</div><div class="small-muted mt-1">TZS {{ number_format($stats['submitted_amount'], 2) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">Paid</div><div class="value mt-2">{{ number_format($stats['paid']) }}</div><div class="small-muted mt-1">TZS {{ number_format($stats['paid_amount'], 2) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="metric"><div class="label">Not paid</div><div class="value mt-2">{{ number_format($stats['unpaid']) }}</div><div class="small-muted mt-1">TZS {{ number_format($stats['unpaid_amount'], 2) }}</div></div></div>
</div>
<section class="panel p-3">
    <form method="GET" class="row g-2 align-items-end mb-3">
        <div class="col-sm-4"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="submitted" @selected($status==='submitted')>Submitted</option><option value="unpaid" @selected($status==='unpaid')>Not paid</option><option value="paid" @selected($status==='paid')>Paid</option><option value="all" @selected($status==='all')>All</option></select></div>
        <div class="col-sm-5"><label class="form-label" for="search">Search</label><input class="form-control" id="search" name="search" value="{{ $search }}" placeholder="Client, invoice number or supplier"></div>
        <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Filter</button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Client</th><th>Invoice</th><th>Supplier</th><th>Invoice date</th><th>Due date</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($invoices as $invoice)<tr><td>{{ $invoice->client_id }}</td><td class="fw-semibold">{{ $invoice->invoice_number }}</td><td>{{ $invoice->supplier_name }}</td><td>{{ $invoice->issued_at->format('d M Y') }}</td><td>{{ $invoice->due_at?->format('d M Y') ?? '—' }}</td><td class="text-end text-nowrap">{{ $invoice->currency }} {{ number_format((float)$invoice->amount, 2) }}</td><td><span class="badge {{ $invoice->status==='paid'?'text-bg-success':($invoice->status==='unpaid'?'text-bg-danger':'text-bg-warning') }}">{{ $invoice->status==='paid'?'Paid':($invoice->status==='unpaid'?'Not paid':'Submitted') }}</span></td><td class="text-nowrap"><a class="btn btn-sm btn-primary" href="{{ route('client-invoice-review.show', $invoice) }}">Review</a><a class="btn btn-sm btn-outline-secondary ms-1" href="{{ route('client-invoice-review.attachment', $invoice) }}" title="Download attachment"><i class="bi bi-download"></i></a><form class="d-inline ms-1" method="POST" action="{{ route('client-invoice-review.destroy', $invoice) }}" data-confirm="Delete client invoice {{ $invoice->invoice_number }}? This also removes its stored attachment." data-confirm-title="Delete client invoice?" data-confirm-button="Delete invoice" data-confirm-icon="warning" data-confirm-color="#dc3545">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" title="Delete invoice" aria-label="Delete invoice"><i class="bi bi-trash"></i></button></form></td></tr>
    @empty<tr><td colspan="8" class="text-center text-secondary py-4">No client invoices match this filter.</td></tr>@endforelse
    </tbody></table></div><div class="mt-3">{{ $invoices->links() }}</div>
</section>
@endsection
