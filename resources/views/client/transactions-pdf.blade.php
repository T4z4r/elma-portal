<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Transactions · {{ $clientUser->client_id }}</title>
    <style>
        @page { margin: 26px 30px 38px; }
        body { font-family: DejaVu Sans, sans-serif; color: #26323b; font-size: 9px; }
        .header { border-bottom: 3px solid {{ $accentColor }}; padding-bottom: 12px; margin-bottom: 14px; }
        .brand { color: {{ $primaryColor }}; font-size: 20px; font-weight: bold; }
        .brand img { max-height: 48px; max-width: 180px; }
        .tagline, .muted { color: #68747e; }
        h1 { font-size: 16px; margin: 12px 0 4px; color: {{ $primaryColor }}; }
        .meta { width: 100%; margin: 12px 0; }
        .meta td { padding: 3px 12px 3px 0; }
        .summary { background: #f1f5f8; border-left: 4px solid {{ $accentColor }}; padding: 8px 10px; margin: 12px 0; }
        table.transactions { width: 100%; border-collapse: collapse; }
        .transactions th { background: {{ $primaryColor }}; color: #fff; text-align: left; padding: 7px 5px; font-size: 8px; }
        .transactions td { border-bottom: 1px solid #dce2e7; padding: 6px 5px; vertical-align: top; }
        .transactions tr:nth-child(even) td { background: #f7f9fa; }
        .right { text-align: right; white-space: nowrap; }
        .ref { font-family: DejaVu Sans Mono, monospace; }
        .status { font-weight: bold; }
        .notice { color: #9b5d08; background: #fff5df; border: 1px solid #f1d698; padding: 7px; margin-bottom: 10px; }
        .footer { position: fixed; bottom: -22px; left: 0; right: 0; color: #68747e; font-size: 8px; border-top: 1px solid #dce2e7; padding-top: 5px; }
        .page-number:after { content: counter(page); }
    </style>
</head>
<body>
    @php
        $amountTotal = collect($payments)->sum(fn ($payment) => (float) ($payment['amount'] ?? 0));
        $feeTotal = collect($payments)->sum(fn ($payment) => (float) ($payment['transactionFee'] ?? 0));
    @endphp
    <div class="header">
        @if($logoDataUri)<img src="{{ $logoDataUri }}" alt="{{ $branding?->company_name ?: 'Elma Bank' }}">@else<div class="brand">{{ $branding?->company_name ?: 'ELMA BANK' }}</div>@endif
        @if($branding?->tagline)<div class="tagline">{{ $branding->tagline }}</div>@endif
        @if($branding?->address)<div class="muted">{{ $branding->address }}</div>@endif
        <h1>Transaction Report</h1>
        <div class="muted">Generated {{ now()->format('d M Y H:i') }}</div>
    </div>
    <table class="meta"><tr>
        <td><strong>Client:</strong> {{ $clientUser->client_id }}</td>
        <td><strong>Account user:</strong> {{ $clientUser->name }}</td>
        <td><strong>Service:</strong> {{ $filters['service'] ?? 'ALL' }}</td>
        <td><strong>Status:</strong> {{ $filters['status'] ?? 'ALL' }}</td>
    </tr><tr>
        <td><strong>From:</strong> {{ $filters['fromDate'] ?? 'Any date' }}</td>
        <td><strong>To:</strong> {{ $filters['toDate'] ?? 'Any date' }}</td>
        <td colspan="2"><strong>Matching transactions:</strong> {{ number_format($totalRecords) }}</td>
    </tr></table>
    <div class="summary"><strong>Included:</strong> {{ number_format(count($payments)) }} transactions &nbsp; | &nbsp; <strong>Payment amount:</strong> TZS {{ number_format($amountTotal, 2) }} &nbsp; | &nbsp; <strong>Transaction charges:</strong> TZS {{ number_format($feeTotal, 2) }}<br><span class="muted">Revenue shares are estimates from the applicable reference fee band.</span></div>
    @if($partial)<div class="notice">This report is partial. It includes the first 10,000 transactions out of {{ number_format($totalRecords) }} matching records. Narrow the date range or filters for a complete report.</div>@endif
    <table class="transactions">
        <thead><tr><th>Date</th><th>Reference</th><th>Service</th><th class="right">Amount (TZS)</th><th class="right">Charges (TZS)</th><th class="right">Craft share (TZS)</th><th class="right">Client share (TZS)</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($payments as $index => $payment)
            @php($breakdown = $breakdowns[$index] ?? null)
            <tr>
                <td>{{ !empty($payment['paymentDate']) ? \Illuminate\Support\Carbon::parse($payment['paymentDate'])->format('d M Y H:i') : '—' }}</td>
                <td class="ref">{{ \App\Support\TransactionReference::display($payment['transactionId'] ?? null, (string) ($payment['service'] ?? '')) }}</td>
                <td>{{ $payment['service'] ?? '—' }}</td>
                <td class="right">{{ number_format((float) ($payment['amount'] ?? 0), 2) }}</td>
                <td class="right">{{ number_format((float) ($payment['transactionFee'] ?? 0), 2) }}</td>
                <td class="right">{{ $breakdown ? number_format((float) $breakdown['craft_share'], 2) : '—' }}</td>
                <td class="right">{{ $breakdown ? number_format((float) $breakdown['client_share'], 2) : '—' }}</td>
                <td class="status">{{ \App\Support\PaymentStatus::label($payment['status'] ?? '') }}</td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center;padding:16px">No transactions found for the selected filters.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="footer">{{ $branding?->footer_note ?: 'Elma Bank · GEPG / LUKU Transactions' }} <span style="float:right">Page <span class="page-number"></span></span></div>
</body>
</html>
