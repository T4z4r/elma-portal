@extends('layouts.app')
@section('title', 'Invoice '.$invoice->invoice_number)
@section('heading', 'Craft-to-NMB invoice')
@section('content')
@php($statement = $invoice->statement ?? [])
@php($services = $statement['services'] ?? [])
@php($subtotal = (float)($statement['subtotal'] ?? 0))
@php($taxAmount = (float)($statement['taxAmount'] ?? 0))
@php($taxRate = (float)($statement['taxRate'] ?? 0))
@php($netPayable = (float)($statement['netPayable'] ?? ($subtotal + $taxAmount)))
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print"><a class="btn btn-outline-secondary" href="{{ route('craft-nmb.index', ['periodType' => $invoice->period_type, 'period' => $invoice->period_key, 'section' => 'invoices']) }}"><i class="bi bi-arrow-left me-1"></i>Back to NMB invoices</a><div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / Save PDF</button><a class="btn btn-outline-secondary" href="{{ route('invoice-register.edit',['craft-nmb',$invoice->id]) }}"><i class="bi bi-pencil me-1"></i>Edit</a><a class="btn btn-success" href="{{ route('invoice-register.download',['craft-nmb',$invoice->id]) }}"><i class="bi bi-download me-1"></i>Download PDF</a><form method="POST" action="{{ route('invoice-register.destroy',['craft-nmb',$invoice->id]) }}" data-confirm="Delete invoice {{ $invoice->invoice_number }}? This cannot be undone.">@csrf @method('DELETE')<button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button></form></div></div>
<article class="craft-invoice" style="--invoice-primary:{{ $branding?->primary_color ?? '#175b8c' }};--invoice-accent:{{ $branding?->accent_color ?? '#e89125' }}">
    <header class="ci-header">
        <div class="ci-title"><div class="ci-label">Invoice</div><h2>ANNETH</h2><div class="ci-period">{{ $invoice->period_label }}</div></div>
        <div class="ci-biller"><div class="ci-label">Billed by</div><div class="ci-company">{{ $branding?->company_name ?? 'Craft Silicon' }}</div>@if($branding?->tagline)<div class="ci-muted">{{ $branding->tagline }}</div>@endif
            <address class="ci-address">{{ $branding?->address ?? 'Address not configured' }}@if($branding?->phone)<br>{{ $branding->phone }}@endif @if($branding?->email)<br>{{ $branding->email }}@endif</address>
        </div>
    </header>
    <section class="ci-parties-meta">
        <div class="ci-billed-to"><div class="ci-label">Billed to</div><div class="ci-name">NMB Bank Plc</div><div class="ci-muted">GEPG and LUKU settlement</div></div>
        <div class="ci-meta">
            <div><span class="ci-label">Date issued</span><strong>{{ $invoice->created_at->format('d/m/Y') }}</strong></div>
            <div><span class="ci-label">Invoice number</span><strong>{{ $invoice->invoice_number }}</strong></div>
            <div><span class="ci-label">Amount due</span><strong>TZS {{ number_format($netPayable, 2) }}</strong></div>
            <div><span class="ci-label">Due date</span><strong>{{ $invoice->created_at->copy()->addDays(30)->format('d/m/Y') }}</strong></div>
        </div>
    </section>
    <div class="table-responsive"><table class="ci-table"><thead><tr><th>Description</th><th class="text-end">Rate (TZS)</th><th class="text-end">Qty</th><th class="text-end">Amount (TZS)</th></tr></thead><tbody>
        @foreach(['GEPG', 'LUKU'] as $service)
            @php($serviceCount = (int)($services[$service]['transactionCount'] ?? 0))
            @php($serviceAmount = (float)($services[$service]['craftSettlement'] ?? 0))
            <tr><td><strong>{{ $service }} transactions</strong><span class="ci-muted d-block">Craft settlement for {{ $invoice->period_label }}.</span></td><td class="text-end">{{ $serviceCount > 0 ? number_format($serviceAmount / $serviceCount, 2) : '—' }}</td><td class="text-end">{{ number_format($serviceCount) }}</td><td class="text-end">{{ number_format($serviceAmount, 2) }}</td></tr>
        @endforeach
    </tbody></table></div>
    <section class="ci-total">
        <div><span>Subtotal</span><strong>TZS {{ number_format($subtotal, 2) }}</strong></div>
        <div><span>VAT ({{ number_format($taxRate, 2) }}%)</span><strong>TZS {{ number_format($taxAmount, 2) }}</strong></div>
        <div class="ci-grand"><span>Total</span><strong>TZS {{ number_format($netPayable, 2) }}</strong></div>
    </section>
    <section class="ci-amount-words"><span class="ci-label">Amount in words</span><strong>{{ \App\Support\AmountInWords::tanzanianShillings($netPayable) }}</strong></section>
    <div class="ci-note">This invoice reflects the Craft settlement payable by NMB for the selected GEPG and LUKU billing period.</div>
    <footer class="ci-footer">{{ $branding?->footer_note ?? 'Thank you for your business.' }}</footer>
</article>
@endsection
@push('styles')
<style>
.craft-invoice{max-width:1050px;margin:0 auto;padding:clamp(24px,4vw,48px);background:#fff;border:1px solid #e2e7eb;border-radius:8px;box-shadow:0 12px 35px rgba(26,39,52,.08);color:#26323b}.ci-header{display:flex;justify-content:space-between;align-items:flex-start;gap:32px;padding-bottom:24px}.ci-title{flex:1}.ci-title h2{margin:3px 0;color:var(--invoice-primary);font-size:2.8rem;font-weight:600;letter-spacing:-.04em}.ci-period{color:#52616b;font-size:.95rem}.ci-biller{width:245px;text-align:right}.ci-company{margin-top:3px;color:var(--invoice-primary);font-size:1rem;font-weight:750}.ci-label{display:block;color:#596bd8;font-size:.78rem;font-weight:600}.ci-muted{color:#64717b;font-size:.83rem}.ci-address{margin:5px 0 0;color:#3f4b54;font-size:.83rem;font-style:normal;line-height:1.55}.ci-parties-meta{display:grid;grid-template-columns:minmax(180px,1fr) 2fr;gap:24px;padding:10px 0 48px}.ci-name{margin-top:4px;font-size:.95rem;font-weight:650}.ci-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px 14px}.ci-meta strong{display:block;margin-top:4px;font-size:.86rem}.ci-table{width:100%;border-collapse:collapse}.ci-table thead{border-top:2px solid var(--invoice-primary)}.ci-table th{padding:12px 8px;color:var(--invoice-primary);font-size:.68rem;font-weight:600;letter-spacing:.04em;text-align:left;text-transform:uppercase}.ci-table td{padding:14px 8px;border-bottom:1px solid #dfe4e7;font-size:.84rem;vertical-align:top}.ci-table .text-end{text-align:right;white-space:nowrap}.ci-total{width:min(100%,390px);margin:22px 0 0 auto}.ci-total>div{display:flex;justify-content:space-between;gap:16px;padding:6px 0;font-size:.87rem}.ci-grand{margin-top:5px;border-top:2px solid var(--invoice-primary);font-weight:750}.ci-amount-words{margin-top:24px;padding-top:12px}.ci-amount-words strong{display:block;margin-top:5px;font-size:.85rem;font-weight:600}.ci-note{margin-top:22px;color:#65727b;font-size:.8rem}.ci-footer{margin-top:16px;padding-top:12px;border-top:1px solid #e5e8eb;color:var(--invoice-primary);font-size:.82rem;font-weight:650}
@page{size:A4;margin:14mm}@media print{body{background:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-print,aside,.topbar,.page-titlebar{display:none!important}.main,.content-scroll{display:block!important;height:auto!important;margin:0!important;padding:0!important;overflow:visible!important}.craft-invoice{max-width:none!important;padding:0!important;border:0!important;border-radius:0!important;box-shadow:none!important}.ci-header,.ci-parties-meta,.ci-table,.ci-total,.ci-amount-words{break-inside:avoid}}
@media(max-width:650px){.ci-header{flex-direction:column}.ci-biller{text-align:left;width:auto}.ci-parties-meta{grid-template-columns:1fr;padding-bottom:28px}.ci-meta{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endpush
