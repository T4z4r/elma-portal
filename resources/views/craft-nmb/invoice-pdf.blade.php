@php
    $statement = $invoice->statement ?? [];
    $services = $statement['services'] ?? [];
    $subtotal = (float)($statement['subtotal'] ?? 0);
    $taxAmount = (float)($statement['taxAmount'] ?? 0);
    $taxRate = (float)($statement['taxRate'] ?? 0);
    $total = (float)($statement['netPayable'] ?? ($subtotal + $taxAmount));
    $primary = $branding?->primary_color ?? '#175b8c';
    $accent = $branding?->accent_color ?? '#e89125';
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><style>
    @page{margin:32px 42px 42px}*{box-sizing:border-box}body{font-family:DejaVu Sans,sans-serif;color:#26323b;font-size:10px;line-height:1.45;margin:0}.top-rule{height:5px;background:{{ $primary }};margin:-32px -42px 25px}.header,.meta,.parties,.items,.totals{width:100%;border-collapse:collapse}.header td{vertical-align:top;padding:0 0 22px}.title{width:55%}.title-label,.label{font-size:8px;color:#596bd8;font-weight:bold}.title h1{font-size:34px;line-height:1.1;color:{{ $primary }};margin:5px 0 4px;font-weight:600}.period{font-size:10px;color:#52616b}.biller{text-align:right;width:45%}.company{font-size:12px;color:{{ $primary }};font-weight:bold;margin-top:4px}.muted{color:#64717b;font-size:9px}.address{margin-top:5px;color:#3f4b54;font-size:9px;white-space:pre-line}.parties{margin:8px 0 43px}.parties td{vertical-align:top}.billed-to{width:36%}.meta td{vertical-align:top;padding:0 8px 14px 0}.meta strong{display:block;margin-top:5px;font-size:9px}.items thead{border-top:2px solid {{ $primary }}}.items th{padding:10px 7px;text-transform:uppercase;font-size:7px;letter-spacing:.4px;text-align:left;color:{{ $primary }}}.items th.right,.items td.right{text-align:right;white-space:nowrap}.items td{padding:12px 7px;border-bottom:1px solid #dfe4e7;vertical-align:top;font-size:9px}.item-title{font-weight:bold}.item-note{font-size:8px;color:#64717b;margin-top:3px}.totals{width:48%;margin:20px 0 0 auto}.totals td{padding:6px 0}.totals .right{text-align:right;white-space:nowrap}.totals .grand td{border-top:2px solid {{ $primary }};padding-top:9px;font-weight:bold;font-size:11px}.words{margin-top:24px}.words strong{display:block;font-size:9px;margin-top:5px}.note{font-size:8px;color:#65727b;margin-top:20px}.footer{margin-top:16px;border-top:1px solid #e5e8eb;padding-top:10px;font-size:8px;color:{{ $primary }};font-weight:bold}
</style></head><body>
<div class="top-rule"></div>
<table class="header"><tr><td class="title"><div class="title-label">Invoice</div><h1>ANNETH</h1><div class="period">{{ $invoice->period_label }}</div></td><td class="biller"><div class="label">Billed by</div><div class="company">{{ $branding?->company_name ?? 'Craft Silicon' }}</div>@if($branding?->tagline)<div class="muted">{{ $branding->tagline }}</div>@endif<div class="address">{{ $branding?->address ?? 'Address not configured' }}@if($branding?->phone)
{{ $branding->phone }}@endif @if($branding?->email)
{{ $branding->email }}@endif</div></td></tr></table>
<table class="parties"><tr><td class="billed-to"><div class="label">Billed to</div><div class="company" style="color:#26323b">NMB Bank Plc</div><div class="muted">GEPG and LUKU settlement</div></td><td><table class="meta"><tr><td><div class="label">Date issued</div><strong>{{ $invoice->created_at->format('d/m/Y') }}</strong></td><td><div class="label">Invoice number</div><strong>{{ $invoice->invoice_number }}</strong></td><td><div class="label">Amount due</div><strong>TZS {{ number_format($total, 2) }}</strong></td></tr><tr><td><div class="label">Due date</div><strong>{{ $invoice->created_at->copy()->addDays(30)->format('d/m/Y') }}</strong></td><td><div class="label">Period</div><strong>{{ $invoice->period_start->format('d/m/Y') }} - {{ $invoice->period_end->format('d/m/Y') }}</strong></td><td></td></tr></table></td></tr></table>
<table class="items"><thead><tr><th>Description</th><th class="right" style="width:18%">Rate (TZS)</th><th class="right" style="width:12%">Qty</th><th class="right" style="width:20%">Amount (TZS)</th></tr></thead><tbody>
@foreach(['GEPG', 'LUKU'] as $service)
    @php($count = (int)($services[$service]['transactionCount'] ?? 0))
    @php($amount = (float)($services[$service]['craftSettlement'] ?? 0))
    <tr><td><div class="item-title">{{ $service }} transactions</div><div class="item-note">Craft settlement for {{ $invoice->period_label }}.</div></td><td class="right">{{ $count > 0 ? number_format($amount / $count, 2) : '-' }}</td><td class="right">{{ number_format($count) }}</td><td class="right">{{ number_format($amount, 2) }}</td></tr>
@endforeach
</tbody></table>
<table class="totals"><tr><td>Subtotal</td><td class="right">TZS {{ number_format($subtotal, 2) }}</td></tr><tr><td>VAT ({{ number_format($taxRate, 2) }}%)</td><td class="right">TZS {{ number_format($taxAmount, 2) }}</td></tr><tr class="grand"><td>Total</td><td class="right">TZS {{ number_format($total, 2) }}</td></tr></table>
<div class="words"><div class="label">Amount in words</div><strong>{{ \App\Support\AmountInWords::tanzanianShillings($total) }}</strong></div>
<div class="note">This invoice reflects the Craft settlement payable by NMB for the selected GEPG and LUKU billing period.</div>
<div class="footer">{{ $branding?->footer_note ?? 'Thank you for your business.' }}</div>
</body></html>
