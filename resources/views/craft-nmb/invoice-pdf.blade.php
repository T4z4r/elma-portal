@php
    $statement = $invoice->statement ?? [];
    $services = $statement['services'] ?? [];
    $subtotal = (float) ($statement['subtotal'] ?? 0);
    $taxRate = (float) ($statement['taxRate'] ?? 0);
    $taxAmount = (float) ($statement['taxAmount'] ?? 0);
    $total = (float) ($statement['netPayable'] ?? ($subtotal + $taxAmount));
    $primary = $branding?->primary_color ?? '#175b8c';
    $issuedAt = $invoice->created_at ?? now();
    $dateDue = $issuedAt->copy()->addDays(30);
    $bankDetails = [
        'Account Name' => $branding?->bank_account_name,
        'Bank Name' => $branding?->bank_name,
        'Account Number' => $branding?->bank_account_number,
        'SWIFT' => $branding?->bank_swift,
    ];
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><style>
    @page{size:A4;margin:34px 42px 38px}*{box-sizing:border-box}body{font-family:"DejaVu Serif",serif;color:#151515;font-size:10px;line-height:1.4;margin:0}.masthead{width:100%;border-collapse:collapse;margin-bottom:40px}.masthead td{vertical-align:top}.issuer{width:38%;font-size:9px}.issuer-name{font-weight:bold;font-size:10px}.issuer-address{white-space:pre-line}.wordmark{width:30%;text-align:center;padding-top:4px}.wordmark img{display:block;width:105px;height:auto;max-height:55px;margin:0 auto 4px}.logo-fallback{color:{{ $primary }};font-family:DejaVu Sans,sans-serif;font-size:14px;font-weight:bold}.logo-fallback small{display:block;font-size:6px;font-weight:normal}.meta{width:32%;text-align:right;font-size:9px}.meta-title{font-size:12px;font-weight:bold;font-style:italic;margin-bottom:7px}.meta-details{margin-left:auto;border-collapse:collapse;font-size:9px}.meta-details td{padding:1px 0 1px 10px;text-align:right}.recipient-meta{width:100%;border-collapse:collapse;margin-bottom:34px}.recipient-meta td{vertical-align:top}.recipient{width:58%;font-size:9px}.recipient-lines{white-space:pre-line}.recipient-name{font-weight:bold}.invoice-details{width:42%;text-align:right;font-size:9px}.invoice-details div{margin-bottom:4px}.tax-lines{margin-top:18px;font-size:9px;font-weight:bold}.items{width:100%;border-collapse:collapse;table-layout:fixed;margin-bottom:0}.items th,.items td{border:1px solid #222;padding:5px 7px}.items th{text-align:left;font-size:9px}.items th.quantity,.items td.quantity{width:13%;text-align:right}.items th.amount,.items td.amount{width:22%;text-align:right}.items td.description{font-size:9px}.items .period-heading{font-weight:bold;background:#fff}.items .service-name{font-style:italic}.items tfoot td{height:21px}.items .summary-label{text-align:right;font-weight:normal}.items .summary-total{font-weight:bold}.amount-words{margin-top:18px;min-height:38px;font-size:9px}.amount-words strong{font-weight:bold}.bank-details{width:100%;border-collapse:collapse;margin-top:13px;table-layout:fixed;font-size:9px}.bank-details td{border:1px solid #333;padding:4px 6px;height:20px}.bank-details .bank-label{width:48%}.bank-details .bank-value{font-weight:bold}.bank-title{font-weight:bold}.thanks{text-align:center;margin-top:32px;font-size:10px;font-weight:bold;font-style:italic;color:#151515}.page-footer{margin-top:7px;text-align:center;font-size:8px;color:#555}
</style></head><body>
<table class="masthead"><tr>
    <td class="issuer"><div class="issuer-name">CRAFT SILICON LTD</div>
        @if($branding?->address)<div class="issuer-address">{{ $branding->address }}</div>@endif
        @if($branding?->phone)<div>Phone: {{ $branding->phone }}</div>@endif
        @if($branding?->email)<div>{{ $branding->email }}</div>@endif
    </td>
    <td class="wordmark">@if($logoDataUri)<img src="{{ $logoDataUri }}" width="105" alt="Craft Silicon - Thinking. Crafting. Transforming.">@else<div class="logo-fallback">Craft Silicon<small>Thinking. Crafting. Transforming.</small></div>@endif</td>
    <td class="meta"><div class="meta-title">PROFORMA INVOICE</div>
        <table class="meta-details"><tr><td>No.:</td><td>{{ $invoice->invoice_number }}</td></tr><tr><td>Date:</td><td>{{ $issuedAt->format('d/m/Y') }}</td></tr><tr><td>Due:</td><td>{{ $dateDue->format('d/m/Y') }}</td></tr></table>
    </td>
</tr></table>
<table class="recipient-meta"><tr>
    <td class="recipient"><div>To,</div><div class="recipient-name">NMB Bank Plc</div>
        @if($branding?->recipient_address)<div class="recipient-lines">{{ $branding->recipient_address }}</div>@endif
        <div class="tax-lines">
            @if($branding?->tax_identification_number)<div>TIN NO: {{ $branding->tax_identification_number }}</div>@endif
            @if($branding?->vat_registration_number)<div>VAT NO: {{ $branding->vat_registration_number }}</div>@endif
        </div>
    </td>
    <td class="invoice-details"><div><strong>Billing period:</strong> {{ $invoice->period_label }}</div><div><strong>Amount due:</strong> TZS {{ number_format($total, 2) }}</div></td>
</tr></table>
<table class="items"><thead><tr><th class="period-heading" colspan="3">DESCRIPTION: {{ $invoice->period_label }}</th></tr><tr><th>Description</th><th class="quantity">QUANTITY</th><th class="amount">AMOUNT (TZS)</th></tr></thead><tbody>
@foreach(['GEPG', 'LUKU'] as $service)
    @php($count = (int) ($services[$service]['transactionCount'] ?? 0))
    @php($amount = (float) ($services[$service]['craftSettlement'] ?? 0))
    <tr><td class="description service-name">{{ $service }} transactions - Craft settlement share</td><td class="quantity">{{ number_format($count) }}</td><td class="amount">{{ number_format($amount, 2) }}</td></tr>
@endforeach
</tbody><tfoot>
    <tr><td colspan="2" class="summary-label">SUBTOTAL</td><td class="amount">{{ number_format($subtotal, 2) }}</td></tr>
    <tr><td colspan="2" class="summary-label">VAT{{ $taxRate > 0 ? ' '.number_format($taxRate, 2).'%' : '' }}</td><td class="amount">{{ number_format($taxAmount, 2) }}</td></tr>
    <tr><td colspan="2" class="summary-label summary-total">TOTAL</td><td class="amount summary-total">{{ number_format($total, 2) }}</td></tr>
</tfoot></table>
<div class="amount-words"><strong>Amount in Words:</strong><br>{{ \App\Support\AmountInWords::tanzanianShillings($total) }}</div>
<table class="bank-details"><tr><td class="bank-title" colspan="2">Bank Details:</td></tr>
@foreach($bankDetails as $label => $value)<tr><td class="bank-label">{{ $label }}:</td><td class="bank-value">{{ $value ?: ' ' }}</td></tr>@endforeach
</table>
<div class="thanks">THANK YOU FOR YOUR BUSINESS!</div>
@if($branding?->footer_note)<div class="page-footer">{{ $branding->footer_note }}</div>@endif
</body></html>
