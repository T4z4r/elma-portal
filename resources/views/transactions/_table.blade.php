<div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Transaction ID</th><th>Client</th><th>Service</th><th>Principal</th><th>Gateway fee</th><th>Reference band split</th><th>Status</th><th>Payment date</th></tr></thead>
<tbody>
@forelse($payments as $p)
@php($band=$referenceBreakdowns[$loop->index]??null)
<tr><td class="fw-semibold text-break">{{ $p['transactionId'] ?? '—' }}</td><td>{{ $p['clientId'] ?? '—' }}</td><td><span class="badge {{ ($p['service']??'')==='GEPG'?'text-bg-primary':'text-bg-info' }}">{{ $p['service'] ?? '—' }}</span></td><td>TZS {{ number_format((float)($p['amount']??0),2) }}</td><td>TZS {{ number_format((float)($p['transactionFee']??0),2) }}</td><td>
@if($band)<div class="small fw-semibold">Band fee TZS {{ number_format($band['fee'],2) }}</div><div class="small-muted">NMB {{ number_format($band['nmb_share'],2) }} · Craft settlement {{ number_format($band['craft_settlement'],2) }}</div><div class="small-muted">Craft {{ number_format($band['craft_share'],2) }} · Client {{ number_format($band['client_share'],2) }}</div><div class="small-muted">{{ $band['range'] }} · {{ $band['schedule_version'] }}</div>@else<span class="small-muted">No matching reference band</span>@endif
</td><td>
@php($status=\App\Support\PaymentStatus::normalize($p['status']??''))
<span class="badge {{ \App\Support\PaymentStatus::isSuccessful($status)?'text-bg-success':($status==='PENDING'?'text-bg-warning':($status==='REVERSED'?'text-bg-dark':'text-bg-danger')) }}">{{ \App\Support\PaymentStatus::label($status) }}</span>
</td><td class="small-muted">{{ !empty($p['paymentDate'])? \Illuminate\Support\Carbon::parse($p['paymentDate'])->format('d M Y H:i'):'—' }}</td></tr>
@empty<tr><td colspan="8" class="text-center text-muted py-4">No transactions found.</td></tr>@endforelse
</tbody></table></div>
<div class="small-muted mt-2">Reference band fee and distribution are matched from the saved schedule by service, amount, and transaction date. The gateway fee remains the actual transaction value.</div>
