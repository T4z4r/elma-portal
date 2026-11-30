<div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Transaction ID</th><th>Client</th><th>Service</th><th>Principal</th><th>Fee</th><th>Status</th><th>Payment date</th></tr></thead>
<tbody>
@forelse($payments as $p)
<tr><td class="fw-semibold text-break">{{ $p['transactionId'] ?? '—' }}</td><td>{{ $p['clientId'] ?? '—' }}</td><td><span class="badge {{ ($p['service']??'')==='GEPG'?'text-bg-primary':'text-bg-info' }}">{{ $p['service'] ?? '—' }}</span></td><td>TZS {{ number_format((float)($p['amount']??0),2) }}</td><td>TZS {{ number_format((float)($p['transactionFee']??0),2) }}</td><td>
@php($status=\App\Support\PaymentStatus::normalize($p['status']??''))
<span class="badge {{ \App\Support\PaymentStatus::isSuccessful($status)?'text-bg-success':($status==='PENDING'?'text-bg-warning':($status==='REVERSED'?'text-bg-dark':'text-bg-danger')) }}">{{ \App\Support\PaymentStatus::label($status) }}</span>
</td><td class="small-muted">{{ !empty($p['paymentDate'])? \Illuminate\Support\Carbon::parse($p['paymentDate'])->format('d M Y H:i'):'—' }}</td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">No transactions found.</td></tr>@endforelse
</tbody></table></div>
