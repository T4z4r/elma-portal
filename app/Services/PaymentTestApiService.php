<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymentTestApiService
{
    /** Only operations defined by the supplied Postman collection are callable. */
    public const OPERATIONS = [
        'gepg.verify' => ['label' => 'GEPG · Verify control number', 'path' => '/api/v1.0/gepg/verify-control-number', 'verb' => 'POST', 'changes_state' => false],
        'gepg.pay.single' => ['label' => 'GEPG · Pay single bill', 'path' => '/api/v1.0/gepg/pay-gepg-bill', 'verb' => 'POST', 'changes_state' => true],
        'gepg.pay.multiple' => ['label' => 'GEPG · Pay multiple bills', 'path' => '/api/v1.0/gepg/pay-gepg-bill', 'verb' => 'POST', 'changes_state' => true],
        'gepg.callback.success' => ['label' => 'GEPG · Simulate payment success callback', 'path' => '/api/v1.0/gepg/payment-callback', 'verb' => 'POST', 'changes_state' => true],
        'gepg.callback.reversed' => ['label' => 'GEPG · Simulate reversed payment callback', 'path' => '/api/v1.0/gepg/payment-callback', 'verb' => 'POST', 'changes_state' => true],
        'luku.verify' => ['label' => 'LUKU · Verify meter', 'path' => '/api/v1.0/luku/verify-meter', 'verb' => 'POST', 'changes_state' => false],
        'luku.pay.normal' => ['label' => 'LUKU · Normal payment', 'path' => '/api/v1.0/luku/pay-luku-bill', 'verb' => 'POST', 'changes_state' => true],
        'luku.pay.kopa' => ['label' => 'LUKU · KOPA payment', 'path' => '/api/v1.0/luku/pay-luku-bill', 'verb' => 'POST', 'changes_state' => true],
        'luku.last_token' => ['label' => 'LUKU · Last successful token by meter', 'path' => '/api/v1.0/luku/last-token-by-meter', 'verb' => 'POST', 'changes_state' => false],
        'luku.callback.success' => ['label' => 'LUKU · Simulate payment success callback', 'path' => '/api/v1.0/luku/payment-callback', 'verb' => 'POST', 'changes_state' => true],
        'luku.callback.failure' => ['label' => 'LUKU · Simulate payment failure callback', 'path' => '/api/v1.0/luku/payment-callback', 'verb' => 'POST', 'changes_state' => true],
        'payout.callback' => ['label' => 'NMB · Simulate payout callback', 'path' => '/api/v1/payouts/callback', 'verb' => 'POST', 'changes_state' => true],
    ];

    public function send(string $operation, array $payload): array
    {
        $base = rtrim((string) config('gateway.base_url'), '/');
        if ($base === '' || !filter_var($base, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Configure GATEWAY_BASE_URL before sending gateway requests.');
        }
        if (app()->environment('production') && !str_starts_with(strtolower($base), 'https://')) {
            throw new RuntimeException('Gateway API must use HTTPS in production.');
        }

        $definition = self::OPERATIONS[$operation] ?? null;
        if (!$definition) throw new RuntimeException('That operation is not available in the test console.');

        $request = Http::acceptJson()->asJson()
            ->connectTimeout((int) config('gateway.connect_timeout', 10))
            ->timeout((int) config('gateway.timeout', 30))
            ->withOptions(['verify' => (bool) config('gateway.verify_ssl', true)]);

        if ($operation === 'payout.callback') {
            $token = trim((string) config('gateway.payout_callback_token', ''));
            if ($token !== '') $request = $request->withQueryParameters(['token' => $token]);
        }

        try {
            $response = $request->post($base.$definition['path'], $payload);
        } catch (ConnectionException) {
            throw new RuntimeException('The UAT gateway could not be reached. Check the test host and network, then verify gateway state before retrying a payment.');
        }

        $body = $response->json();
        if (!$response->successful()) {
            throw new RuntimeException('UAT gateway returned HTTP '.$response->status().'. Check the payload and gateway state before retrying.');
        }

        return [
            'status' => $response->status(),
            'correlation_id' => $response->header('X-Correlation-ID') ?? $response->header('X-Request-ID'),
            'body' => is_array($body) ? $body : ['response' => $response->body()],
        ];
    }
}
