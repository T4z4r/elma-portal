@extends('layouts.app')
@section('title', 'Invoice '.$invoice->invoice_number)
@section('heading', 'Craft-to-NMB invoice')
@section('content')
@php
    $statement = $invoice->statement ?? [];
    $services = $statement['services'] ?? [];
    $subtotal = (float) ($statement['subtotal'] ?? 0);
    $taxRate = (float) ($statement['taxRate'] ?? 0);
    $taxAmount = (float) ($statement['taxAmount'] ?? 0);
    $total = (float) ($statement['netPayable'] ?? ($subtotal + $taxAmount));
    $issuedAt = $invoice->created_at ?? now();
    $dateDue = $issuedAt->copy()->addDays(30);
    $bankDetails = [
        'Account Name' => $branding?->bank_account_name,
        'Bank Name' => $branding?->bank_name,
        'Account Number' => $branding?->bank_account_number,
        'SWIFT' => $branding?->bank_swift,
    ];
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print"><a class="btn btn-outline-secondary" href="{{ route('craft-nmb.index', ['periodType' => $invoice->period_type, 'period' => $invoice->period_key, 'section' => 'invoices']) }}"><i class="bi bi-arrow-left me-1"></i>Back to NMB invoices</a><div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / Save PDF</button><a class="btn btn-outline-secondary" href="{{ route('invoice-register.edit',['craft-nmb',$invoice->id]) }}"><i class="bi bi-pencil me-1"></i>Edit</a><a class="btn btn-success" href="{{ route('invoice-register.download',['craft-nmb',$invoice->id]) }}"><i class="bi bi-download me-1"></i>Download PDF</a><form method="POST" action="{{ route('invoice-register.destroy',['craft-nmb',$invoice->id]) }}" data-confirm="Delete invoice {{ $invoice->invoice_number }}? This cannot be undone.">@csrf @method('DELETE')<button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button></form></div></div>
<article class="craft-invoice" style="--invoice-primary:{{ $branding?->primary_color ?? '#175b8c' }}">
    <table class="ci-masthead"><tr>
        <td class="ci-issuer"><strong>CRAFT SILICON LTD</strong>
            @if($branding?->address)<div class="ci-preline">{{ $branding->address }}</div>@endif
            @if($branding?->phone)<div>Phone: {{ $branding->phone }}</div>@endif
            @if($branding?->email)<div>{{ $branding->email }}</div>@endif
        </td>
        <td class="ci-wordmark"><img src="{{ asset('craft-silicon-invoice-logo.jpg') }}" alt="Craft Silicon - Thinking. Crafting. Transforming."></td>
        <td class="ci-invoice-meta"><strong class="ci-proforma">PROFORMA INVOICE</strong><div><span>No.:</span><b>{{ $invoice->invoice_number }}</b></div><div><span>Date:</span><b>{{ $issuedAt->format('d/m/Y') }}</b></div><div><span>Due:</span><b>{{ $dateDue->format('d/m/Y') }}</b></div></td>
    </tr></table>
    <table class="ci-recipient-meta"><tr>
        <td class="ci-recipient"><div>To,</div><strong>NMB Bank Plc</strong>
            @if($branding?->recipient_address)<div class="ci-preline">{{ $branding->recipient_address }}</div>@endif
            <div class="ci-tax-lines">@if($branding?->tax_identification_number)<div>TIN NO: {{ $branding->tax_identification_number }}</div>@endif @if($branding?->vat_registration_number)<div>VAT NO: {{ $branding->vat_registration_number }}</div>@endif</div>
        </td>
        <td class="ci-period-meta"><div><b>Billing period:</b> {{ $invoice->period_label }}</div><div><b>Amount due:</b> TZS {{ number_format($total, 2) }}</div></td>
    </tr></table>
    <table class="ci-items"><thead><tr><th colspan="3">DESCRIPTION: {{ $invoice->period_label }}</th></tr><tr><th>Description</th><th class="ci-quantity">QUANTITY</th><th class="ci-amount">AMOUNT (TZS)</th></tr></thead><tbody>
        @foreach(['GEPG', 'LUKU'] as $service)
            @php($count = (int) ($services[$service]['transactionCount'] ?? 0))
            @php($amount = (float) ($services[$service]['craftSettlement'] ?? 0))
            <tr><td class="ci-service">{{ $service }} transactions - Craft settlement share</td><td class="ci-quantity">{{ number_format($count) }}</td><td class="ci-amount">{{ number_format($amount, 2) }}</td></tr>
        @endforeach
    </tbody><tfoot>
        <tr><td colspan="2" class="ci-total-label">SUBTOTAL</td><td class="ci-amount">{{ number_format($subtotal, 2) }}</td></tr>
        <tr><td colspan="2" class="ci-total-label">VAT{{ $taxRate > 0 ? ' '.number_format($taxRate, 2).'%' : '' }}</td><td class="ci-amount">{{ number_format($taxAmount, 2) }}</td></tr>
        <tr><td colspan="2" class="ci-total-label ci-grand">TOTAL</td><td class="ci-amount ci-grand">{{ number_format($total, 2) }}</td></tr>
    </tfoot></table>
    <div class="ci-words"><strong>Amount in Words:</strong><br>{{ \App\Support\AmountInWords::tanzanianShillings($total) }}</div>
    <table class="ci-bank"><tr><th colspan="2">Bank Details:</th></tr>@foreach($bankDetails as $label => $value)<tr><td>{{ $label }}:</td><td><strong>{{ $value ?: ' ' }}</strong></td></tr>@endforeach</table>
    <div class="ci-thanks">THANK YOU FOR YOUR BUSINESS!</div>
    @if($branding?->footer_note)<div class="ci-footer-note">{{ $branding->footer_note }}</div>@endif
</article>
@endsection
@push('styles')
<style>
.craft-invoice{--invoice-primary:#175b8c;max-width:960px;margin:0 auto;padding:34px 42px 38px;background:#fff;border:1px solid #e2e7eb;border-radius:8px;box-shadow:0 12px 35px rgba(26,39,52,.08);color:#151515;font-family:Georgia,"Times New Roman",serif;font-size:13px;line-height:1.4}.ci-masthead,.ci-recipient-meta,.ci-items,.ci-bank{width:100%;border-collapse:collapse}.ci-masthead{margin-bottom:40px}.ci-masthead td,.ci-recipient-meta td{vertical-align:top}.ci-issuer{width:38%;font-size:12px}.ci-issuer>strong{font-size:13px}.ci-preline{white-space:pre-line}.ci-wordmark{width:30%;padding-top:8px;text-align:center}.ci-wordmark img{display:block;width:130px;max-width:100%;height:auto;margin:0 auto 5px}.ci-invoice-meta{width:32%;text-align:right;font-size:12px}.ci-invoice-meta>div{display:flex;justify-content:flex-end;gap:16px;margin-top:3px}.ci-proforma{display:block;margin-bottom:7px;font-size:14px;font-style:italic}.ci-recipient-meta{margin-bottom:34px}.ci-recipient{width:58%;font-size:12px}.ci-recipient>strong{display:block}.ci-tax-lines{margin-top:18px;font-weight:700}.ci-period-meta{width:42%;text-align:right;font-size:12px}.ci-period-meta>div{margin-bottom:4px}.ci-items{table-layout:fixed;font-size:12px}.ci-items th,.ci-items td{border:1px solid #333;padding:7px 9px}.ci-items th{text-align:left;font-size:11px}.ci-items th:first-child{font-weight:700}.ci-items th.ci-quantity,.ci-items td.ci-quantity{width:13%;text-align:right}.ci-items th.ci-amount,.ci-items td.ci-amount{width:22%;text-align:right;white-space:nowrap}.ci-service{font-style:italic}.ci-items tfoot td{height:30px}.ci-total-label{text-align:right}.ci-grand{font-weight:700}.ci-words{margin-top:20px;min-height:44px;font-size:12px}.ci-bank{margin-top:13px;font-size:12px}.ci-bank th,.ci-bank td{border:1px solid #333;padding:6px 9px;height:28px;text-align:left}.ci-bank td:first-child{width:48%}.ci-thanks{margin-top:32px;text-align:center;color:#151515;font-size:13px;font-weight:700;font-style:italic}.ci-footer-note{margin-top:8px;text-align:center;font-size:10px;color:#555}
@page{size:A4;margin:14mm}@media print{body{background:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-print,aside,.topbar,.page-titlebar{display:none!important}.main,.content-scroll{display:block!important;height:auto!important;margin:0!important;padding:0!important;overflow:visible!important}.craft-invoice{max-width:none!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;box-shadow:none!important}.ci-masthead,.ci-recipient-meta,.ci-items,.ci-bank,.ci-words{break-inside:avoid}}
@media(max-width:700px){.craft-invoice{padding:20px 15px}.ci-masthead{margin-bottom:24px}.ci-wordmark{font-size:16px}.ci-issuer,.ci-invoice-meta,.ci-recipient,.ci-period-meta{font-size:10px}.ci-items{font-size:10px}.ci-items th,.ci-items td{padding:5px}.ci-items th.ci-quantity,.ci-items td.ci-quantity{width:17%}.ci-items th.ci-amount,.ci-items td.ci-amount{width:26%}}
</style>
@endpush
