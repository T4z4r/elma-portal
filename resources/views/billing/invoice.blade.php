@extends(($clientViewer ?? false) ? 'layouts.client' : 'layouts.app')
@section('title','Invoice '.$invoice->invoice_number)
@section('heading','Billing invoice')
@section('content')
@php($statement = $invoice->statement ?? [])
@php($baseAmount = (float)($statement['clientCommission'] ?? 0))
@php($adjustments = (float)($statement['adjustments'] ?? 0))
@php($taxAmount = (float)($statement['taxAmount'] ?? 0))
@php($netPayable = (float)($statement['netPayable'] ?? ($baseAmount + $adjustments + $taxAmount)))
@php($serviceCounts = $statement['invoiceTransactionCounts'] ?? [])
@php($serviceCommissions = $statement['invoiceCommissionByService'] ?? [])
@php($hasServiceBreakdown = isset($statement['invoiceTransactionCounts'], $statement['invoiceCommissionByService']))
@php($billedTo = $statement['billedTo'] ?? [])
@php($taxStatus = strtoupper(trim((string)($statement['taxStatus'] ?? ''))))
@php($taxEnabled = $taxAmount != 0 || in_array($taxStatus, ['ENABLED','ACTIVE','APPLIED','APPROVED','TAXABLE'], true))
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <a class="btn btn-outline-secondary" href="{{ ($clientViewer ?? false) ? route('client.billing',['period'=>$invoice->period]) : route('billing.index',['clientId'=>$invoice->client_id,'period'=>$invoice->period,'step'=>2]) }}"><i class="bi bi-arrow-left me-1"></i>Back to billing</a>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / Save PDF</button>
        @if(!($clientViewer??false) && !($shared??false))
            <a class="btn btn-outline-secondary" href="{{ route('invoice-register.edit',['client',$invoice->id]) }}"><i class="bi bi-pencil me-1"></i>Edit</a>
            <a class="btn btn-outline-success" href="{{ route('invoice-register.download',['client',$invoice->id]) }}"><i class="bi bi-download me-1"></i>Download PDF</a>
            <form method="POST" action="{{ route('invoice-register.destroy',['client',$invoice->id]) }}" data-confirm="Delete invoice {{ $invoice->invoice_number }}? This cannot be undone.">@csrf @method('DELETE')<button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button></form>
        @endif
        @if(!($shared??false) && !($clientViewer??false))
            <form method="POST" action="{{ route('billing.invoices.share',$invoice) }}" class="d-flex gap-2">@csrf<select class="form-select" name="expires_in" aria-label="Share link expiry"><option value="7">7 days</option><option value="1">1 day</option><option value="30">30 days</option></select><button class="btn btn-outline-primary"><i class="bi bi-share me-1"></i>Create share link</button></form>
        @endif
    </div>
</div>
@if(session('invoice_share_url'))<div class="alert alert-success no-print"><label for="invoice-share-url" class="form-label fw-semibold">Shareable invoice link</label><div class="input-group"><input id="invoice-share-url" class="form-control" readonly value="{{ session('invoice_share_url') }}"><button class="btn btn-outline-success" type="button" onclick="navigator.clipboard.writeText(document.getElementById('invoice-share-url').value).then(()=>this.textContent='Copied')">Copy link</button></div><div class="small mt-1">Anyone with this link can view the invoice until it expires. Creating another link replaces this one.</div></div>@endif
@if($statement['invoiceProvisional']??false)<div class="alert alert-warning no-print"><strong>Running invoice · as of {{ \Illuminate\Support\Carbon::parse($statement['invoiceAsOf'])->format('d M Y') }}</strong><div>This invoice covers transactions recorded so far this month and may change. Regenerate it later to refresh the amount.</div></div>@endif
<article class="invoice-sheet" style="--invoice-primary:{{ $branding->primary_color??'#175b8c' }};--invoice-accent:{{ $branding->accent_color??'#e89125' }}">
    <header class="invoice-header">
        <div class="invoice-issuer">
            <div class="invoice-brand">
                <div><div class="invoice-label">Billed by</div><div class="invoice-company">{{ $branding->company_name??'Elma Bank' }}</div>@if($branding?->tagline)<div class="invoice-tagline">{{ $branding->tagline }}</div>@endif</div>
            </div>
            <address class="invoice-issuer-contact">@if($branding?->address)<span>{{ $branding->address }}</span>@else<span>Address not configured</span>@endif @if($branding?->phone)<span>{{ $branding->phone }}</span>@endif @if($branding?->email)<span>{{ $branding->email }}</span>@endif</address>
        </div>
        <div class="invoice-title"><div class="invoice-kicker">{{ ($statement['invoiceProvisional']??false) ? 'Running payment request' : 'Payment request' }}</div><h2>INVOICE</h2><div class="invoice-period">{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m',$invoice->period)->format('F Y') }}</div>@if($statement['invoiceProvisional']??false)<div class="invoice-muted">To date · {{ \Illuminate\Support\Carbon::parse($statement['invoiceAsOf'])->format('d M Y') }}</div>@endif</div>
    </header>
    <section class="invoice-details"><div><span class="invoice-label">Invoice number</span><strong>{{ $invoice->invoice_number }}</strong></div><div><span class="invoice-label">Invoice date</span><strong>{{ $invoice->created_at->format('d M Y') }}</strong></div><div><span class="invoice-label">Due date</span><strong>{{ $invoice->created_at->format('d M Y') }}</strong></div><div><span class="invoice-label">Amount due</span><strong>TZS {{ number_format($netPayable,2) }}</strong></div></section>
    <section class="invoice-parties"><div class="invoice-billto"><div class="invoice-label">Billed to</div><div class="invoice-client">{{ $billedTo['name']??'Client '.$invoice->client_id }}</div>@if(!empty($billedTo['address']))<address class="invoice-client-address">{{ $billedTo['address'] }}</address>@else<div class="invoice-muted">Address not provided</div>@endif @if(!empty($billedTo['email']))<div class="invoice-muted">{{ $billedTo['email'] }}</div>@endif @if(!empty($billedTo['phone']))<div class="invoice-muted">{{ $billedTo['phone'] }}</div>@endif<div class="invoice-muted">Client account · {{ $invoice->client_id }}</div></div><div class="invoice-status"><span class="invoice-label">Payment status</span><span class="invoice-badge">{{ $statement['paymentStatus']??'UNPAID' }}</span></div></section>
    <div class="invoice-table-wrap"><table class="invoice-table"><thead><tr><th class="invoice-item-col">Item</th><th>Description</th><th class="text-end">Qty</th><th class="text-end">Rate (TZS)</th><th class="text-end">Amount (TZS)</th></tr></thead><tbody>
        @if($hasServiceBreakdown)
            @foreach(['GEPG','LUKU'] as $index=>$serviceName)
                @php($quantity=(int)($serviceCounts[$serviceName]??0))
                @php($lineAmount=(float)($serviceCommissions[$serviceName]??0))
                <tr><td class="invoice-item-col">{{ str_pad((string)($index+1),2,'0',STR_PAD_LEFT) }}</td><td><strong>{{ $serviceName }} transaction commission</strong><span class="invoice-description">Client transaction commission for {{ \Illuminate\Support\Carbon::createFromFormat('!Y-m',$invoice->period)->format('F Y') }}.</span></td><td class="text-end">{{ number_format($quantity) }}</td><td class="text-end">{{ $quantity>0?number_format($lineAmount/$quantity,2):'—' }}</td><td class="text-end">{{ number_format($lineAmount,2) }}</td></tr>
            @endforeach
        @else
            <tr><td class="invoice-item-col">01</td><td><strong>Client transaction commission</strong><span class="invoice-description">{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m',$invoice->period)->format('F Y') }} · Transaction service quantities are unavailable for this previously generated invoice.</span></td><td class="text-end">{{ number_format((int)($statement['successfulTransactions']??0)) }}</td><td class="text-end">—</td><td class="text-end">{{ number_format($baseAmount,2) }}</td></tr>
        @endif
    </tbody></table></div>
    <section class="invoice-summary"><div class="invoice-summary-row"><span>Subtotal</span><strong>TZS {{ number_format($baseAmount,2) }}</strong></div>@if($adjustments != 0)<div class="invoice-summary-row"><span>Adjustments</span><strong>TZS {{ number_format($adjustments,2) }}</strong></div>@endif @if($taxEnabled)<div class="invoice-summary-row"><span>Tax</span><strong>TZS {{ number_format($taxAmount,2) }}</strong></div>@endif<div class="invoice-summary-total"><span>Total due</span><strong>TZS {{ number_format($netPayable,2) }}</strong></div></section>
    <section class="invoice-payment"><div><span class="invoice-label">Amount due</span><strong>TZS {{ number_format($netPayable,2) }}</strong></div><div class="invoice-payment-note">Please quote invoice <strong>{{ $invoice->invoice_number }}</strong> when making payment.</div></section>
    <footer class="invoice-footer"><div class="invoice-thanks">Thank you for your business.</div><div>Billing period: {{ $invoice->period }} · Statement status: {{ $statement['billingStatus']??'—' }}</div>@if($branding?->footer_note)<div class="invoice-footer-note">{{ $branding->footer_note }}</div>@endif</footer>
</article>
@endsection
@push('styles')
<style>
.invoice-sheet{max-width:900px;margin:0 auto;padding:clamp(24px,5vw,58px);background:#fff;border:1px solid #e4e8ec;border-radius:12px;box-shadow:0 12px 38px rgba(26,39,52,.09);color:#27323c}
.invoice-header{display:flex;justify-content:space-between;align-items:flex-start;gap:30px;padding-bottom:25px;border-bottom:2px solid var(--invoice-primary)}.invoice-issuer{min-width:0}.invoice-brand{display:flex;align-items:flex-start;gap:15px}.invoice-company{font-size:1.05rem;font-weight:750;color:var(--invoice-primary)}.invoice-tagline{font-size:.8rem;color:#75818a;margin-top:3px}.invoice-issuer-contact{display:grid;gap:3px;margin:18px 0 0;color:#65717b;font-size:.77rem;font-style:normal;white-space:pre-line}
.invoice-title{text-align:right;flex:0 0 auto}.invoice-kicker,.invoice-label{display:block;color:#79848d;font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.09em}.invoice-title h2{font-weight:800;font-size:2rem;letter-spacing:.08em;color:var(--invoice-primary);margin:.25rem 0}.invoice-period{font-size:.9rem;color:#606c76}.invoice-details{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;padding:18px 0;border-bottom:1px solid #edf0f2}.invoice-details strong{display:block;margin-top:5px;font-size:.9rem}
.invoice-parties{display:flex;justify-content:space-between;align-items:flex-start;padding:25px 0}.invoice-client{font-size:1.08rem;font-weight:700;margin-top:6px}.invoice-client-address{margin:5px 0 0;color:#65717b;font-size:.84rem;font-style:normal;line-height:1.55;white-space:pre-line}.invoice-muted{display:block;font-size:.78rem;color:#7d8790;margin-top:4px}.invoice-status{text-align:right}.invoice-badge{display:inline-block;margin-top:7px;padding:6px 11px;border-radius:99px;background:color-mix(in srgb,var(--invoice-accent) 14%,white);color:#6a4b21;font-size:.74rem;font-weight:700}
.invoice-table-wrap{margin-top:8px}.invoice-table{width:100%;border-collapse:collapse}.invoice-table th{padding:12px 10px;background:color-mix(in srgb,var(--invoice-primary) 6%,white);color:var(--invoice-primary);font-size:.67rem;text-transform:uppercase;letter-spacing:.06em}.invoice-table td{padding:15px 10px;border-bottom:1px solid #edf0f2;font-size:.86rem;vertical-align:top}.invoice-table tbody tr:nth-child(even){background:#fbfcfd}.invoice-table td:not(:nth-child(2)),.invoice-table th:not(:nth-child(2)){font-variant-numeric:tabular-nums;white-space:nowrap}.invoice-item-col{width:54px;color:#89939b}.invoice-description{display:block;margin-top:5px;color:#7d8790;font-size:.77rem}
.invoice-summary{width:min(100%,360px);margin:18px 0 0 auto}.invoice-summary-row,.invoice-summary-total{display:flex;justify-content:space-between;gap:20px;padding:7px 0;font-size:.84rem}.invoice-summary-row{color:#59656f}.invoice-summary strong,.invoice-summary-total strong{font-variant-numeric:tabular-nums}.invoice-summary-total{margin-top:5px;padding:12px 0;border-top:1px solid #dfe5e9;font-size:1rem;font-weight:750;color:#26323b}.invoice-payment{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-top:25px;padding:17px 20px;border-radius:8px;background:var(--invoice-primary);color:#fff}.invoice-payment>div:first-child strong{display:block;margin-top:3px;font-size:1.3rem;font-variant-numeric:tabular-nums}.invoice-payment .invoice-label{color:rgba(255,255,255,.72)}.invoice-payment-note{max-width:270px;text-align:right;font-size:.77rem;color:rgba(255,255,255,.86)}.invoice-footer{margin-top:30px;padding-top:16px;border-top:1px solid #e8ecef;color:#77828b;font-size:.75rem;line-height:1.6;white-space:pre-line}.invoice-thanks{font-weight:700;color:var(--invoice-primary);font-size:.84rem;margin-bottom:3px}.invoice-footer-note{margin-top:9px}
@media(max-width:600px){.invoice-header{flex-direction:column}.invoice-title{text-align:left}.invoice-details{grid-template-columns:1fr 1fr}.invoice-parties{gap:12px}.invoice-payment{align-items:flex-start;flex-direction:column}.invoice-payment-note{text-align:left}.invoice-table{min-width:620px}.invoice-table-wrap{overflow-x:auto}}
@page{size:A4;margin:15mm}
@media print{body{background:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-print,aside,.topbar,.page-titlebar{display:none!important}.main,.content-scroll{display:block!important;height:auto!important;margin:0!important;padding:0!important;overflow:visible!important}.invoice-sheet{max-width:none!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;box-shadow:none!important}.invoice-header,.invoice-details,.invoice-parties,.invoice-table-wrap,.invoice-summary,.invoice-payment,.invoice-footer{break-inside:avoid}.invoice-sheet a{color:inherit;text-decoration:none}}
</style>
@endpush

