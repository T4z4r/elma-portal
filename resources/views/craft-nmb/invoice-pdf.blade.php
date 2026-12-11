@php
    $statement = $invoice->statement ?? [];
    $services = $statement['services'] ?? [];
    $subtotal = (float) ($statement['subtotal'] ?? 0);
    $taxRate = (float) ($statement['taxRate'] ?? 0);
    $taxAmount = (float) ($statement['taxAmount'] ?? 0);
    $total = (float) ($statement['netPayable'] ?? ($subtotal + $taxAmount));
    $primary = $branding?->primary_color ?? '#175b8c';
    $issuedAt = $invoice->created_at ?? now();
    $recipientAddress = preg_replace('/,\s*/', "\n", trim((string) ($branding?->recipient_address ?: 'Ohio Street, P.O. Box 9213, Dar es Salaam, Tanzania')));
    $bankDetails = [
        'Account Name' => $branding?->bank_account_name,
        'Bank Name' => $branding?->bank_name,
        'Account Number' => $branding?->bank_account_number,
        'SWIFT' => $branding?->bank_swift,
    ];
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><style>
    @page{size:A4;margin:68px 42px 38px}*{box-sizing:border-box}body{font-family:"DejaVu Serif",serif;color:#151515;font-size:10px;line-height:1.4;margin:0}.logo-row{width:100%;border-collapse:collapse;margin-bottom:0}.logo-row td{text-align:center;vertical-align:top}.logo-row img{position:relative;left:11px;top:3px;display:block;width:76px;height:auto;margin:0 auto}.masthead{width:100%;border-collapse:collapse;margin-bottom:21px}.masthead td{vertical-align:top}.issuer{position:relative;top:-8px;width:38%;font-size:9px}.issuer-name{font-weight:bold;font-size:10px}.issuer-address{white-space:pre-line}.wordmark{width:30%;text-align:center;padding-top:4px}.masthead-spacer{width:62%}.wordmark img{display:block;width:76px;height:auto;max-height:42px;margin:0 auto 4px}.logo-fallback{color:{{ $primary }};font-family:DejaVu Sans,sans-serif;font-size:14px;font-weight:bold}.logo-fallback small{display:block;font-size:6px;font-weight:normal}.meta-title{font-size:12px;font-weight:bold;font-style:italic;margin-top:-15px;margin-bottom:0}.meta-details{margin-left:auto;border-collapse:collapse;font-size:8px;line-height:1}.meta-details td{padding:0 0 0 10px;text-align:right}.recipient-meta{width:100%;border-collapse:collapse;margin-bottom:12.5px}.recipient-meta td{vertical-align:top}.recipient{width:58%;font-size:9px}.recipient-lines{white-space:pre-line}.recipient-name{font-weight:bold}.invoice-details{width:42%;text-align:right;font-size:9px}.invoice-details div{margin-bottom:4px}.tax-lines{margin-top:34px;font-size:9px;font-weight:bold;line-height:1.2}.items{width:100%;border-collapse:collapse;table-layout:fixed;margin-bottom:0;line-height:1}.items th,.items td{border:1px solid #222;padding:0 4px}.items th{text-align:left;font-size:9px}.items thead th{height:12px;line-height:1;padding-top:0;padding-bottom:0}.items th.quantity,.items td.quantity{width:12%;text-align:right}.items th.amount,.items td.amount{width:15%;text-align:right;white-space:nowrap}.items td.description{font-size:9px}.items .period-heading{font-weight:bold;background:#fff}.items .service-name{font-style:italic}.items tfoot td{height:12px}.items .summary-label{text-align:right;font-weight:normal}.items .summary-total{font-weight:bold}.amount-words{margin-top:11px;min-height:25px;font-size:9px}.amount-words strong{font-weight:bold}.bank-details{width:100%;border-collapse:collapse;margin-top:11px;table-layout:fixed;font-size:9px;line-height:1}.bank-details td{border:1px solid #333;padding:0 6px;height:12px}.bank-details .bank-label{width:48%}.bank-details .bank-value{font-weight:bold}.bank-title{font-weight:bold}.thanks{text-align:center;margin-top:26px;font-size:10px;font-weight:bold;font-style:italic;color:#151515}.page-footer{margin-top:7px;text-align:center;font-size:8px;color:#555}
</style></head><body>
<table class="logo-row"><tr><td>@if($logoDataUri)<img src="{{ $logoDataUri }}" width="76" alt="Craft Silicon - Thinking. Crafting. Transforming.">@else<div class="logo-fallback">Craft Silicon<small>Thinking. Crafting. Transforming.</small></div>@endif</td></tr></table>
<table class="masthead"><tr>
    <td class="issuer"><div class="issuer-name">CRAFT SILICON LTD</div>
        <div class="issuer-address">P.O Box: 5253<br>1st Floor, IT Plaza, Ohio Street<br>Dar-Es-Salaam<br>Tanzania</div>
        <div>Phone: +255 684 207 823</div>
    </td>
    <td class="masthead-spacer"></td>
</tr></table>
<table class="recipient-meta"><tr>
    <td class="recipient"><div>To,</div><div class="recipient-name">{{ $branding?->recipient_name ?: 'NMB Bank Plc' }}</div>
        <div class="recipient-lines">{{ $recipientAddress }}</div>
        <div class="tax-lines">
            @if($branding?->tax_identification_number)<div>TIN NO: {{ $branding->tax_identification_number }}</div>@endif
            @if($branding?->vat_registration_number)<div>VAT NO: {{ $branding->vat_registration_number }}</div>@endif
        </div>
    </td>
    <td class="invoice-details"><div class="meta-title">PROFORMA INVOICE</div><table class="meta-details"><tr><td>No.:</td><td>{{ $invoice->invoice_number }}</td></tr><tr><td>Date:</td><td>{{ $issuedAt->format('d/m/Y') }}</td></tr></table></td>
</tr></table>
<table class="items"><thead><tr><th>DESCRIPTION: {{ $invoice->period_label }}</th><th class="quantity">QUANTITY</th><th class="amount">AMOUNT (TZS)</th></tr></thead><tbody>
@foreach(['GEPG', 'LUKU'] as $service)
    @php($count = (int) ($services[$service]['transactionCount'] ?? 0))
    @php($amount = (float) ($services[$service]['craftSettlement'] ?? 0))
    <tr><td class="description service-name">{{ $service }} transactions</td><td class="quantity">{{ number_format($count) }}</td><td class="amount">{{ number_format($amount, 2) }}</td></tr>
@endforeach
</tbody><tfoot>
    <tr><td colspan="2" class="summary-label">SUB-TOTAL</td><td class="amount">{{ number_format($subtotal, 2) }}</td></tr>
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
