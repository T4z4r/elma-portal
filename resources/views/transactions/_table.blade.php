<div class="table-responsive"><table class="table table-hover align-middle mb-0 transaction-table">
<thead><tr><th>Transaction ID</th><th>Client</th><th>Service</th><th class="text-end">Principal (TZS)</th><th class="text-end">Gateway fee (TZS)</th><th class="text-end">Band fee (TZS)</th><th class="text-end">NMB 60% (TZS)</th><th class="text-end">Craft settlement 40% (TZS)</th><th class="text-end">Craft 20% (TZS)</th><th class="text-end">Client 80% (TZS)</th><th>Reference band</th><th>Status</th><th>Payment date</th></tr></thead>
<tbody>
@forelse($payments as $p)
@php($band=$referenceBreakdowns[$loop->index]??null)
<tr><td class="fw-semibold"><span class="transaction-id" title="{{ $p['transactionId'] ?? '—' }}">{{ $p['transactionId'] ?? '—' }}</span></td><td>{{ $p['clientId'] ?? '—' }}</td><td><span class="badge {{ ($p['service']??'')==='GEPG'?'text-bg-primary':'text-bg-info' }}">{{ $p['service'] ?? '—' }}</span></td><td class="text-end">{{ number_format((float)($p['amount']??0),2) }}</td><td class="text-end">{{ number_format((float)($p['transactionFee']??0),2) }}</td>
<td class="text-end">{{ $band?number_format($band['fee'],2):'—' }}</td><td class="text-end">{{ $band?number_format($band['nmb_share'],2):'—' }}</td><td class="text-end">{{ $band?number_format($band['craft_settlement'],2):'—' }}</td><td class="text-end">{{ $band?number_format($band['craft_share'],2):'—' }}</td><td class="text-end">{{ $band?number_format($band['client_share'],2):'—' }}</td><td>@if($band){{ $band['range'] }}<div class="small-muted">{{ $band['schedule_version'] }}</div>@else<span class="small-muted">No matching band</span>@endif</td><td>
@php($status=\App\Support\PaymentStatus::normalize($p['status']??''))
<span class="badge {{ \App\Support\PaymentStatus::isSuccessful($status)?'text-bg-success':($status==='PENDING'?'text-bg-warning':($status==='REVERSED'?'text-bg-dark':'text-bg-danger')) }}">{{ \App\Support\PaymentStatus::label($status) }}</span>
</td><td class="small-muted">{{ !empty($p['paymentDate'])? \Illuminate\Support\Carbon::parse($p['paymentDate'])->format('d M Y H:i'):'—' }}</td></tr>
@empty<tr><td colspan="13" class="text-center text-muted py-4">No transactions found.</td></tr>@endforelse
</tbody></table></div>
<div class="small-muted mt-2">Reference fee and each distribution share are matched from the saved schedule by service, amount, and transaction date. Gateway fee is the actual transaction value; reference values are schedule estimates.</div>
