@php
    $normalizedPaymentStatus = \App\Support\PaymentStatus::normalize($status ?? '');
    $paymentStatusClass = match ($normalizedPaymentStatus) {
        'SUCCESS' => 'status-success',
        'ACCEPTED' => 'status-accepted',
        'PENDING', 'PROCESSING' => 'status-pending',
        'FAILED', 'REVERSED' => 'status-failed',
        default => 'status-neutral',
    };
@endphp
<span class="status-badge {{ $paymentStatusClass }}"><span class="status-dot" aria-hidden="true"></span>{{ \App\Support\PaymentStatus::label($normalizedPaymentStatus) }}</span>
