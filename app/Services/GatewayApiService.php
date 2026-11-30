<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GatewayApiService
{
    protected function request(?string $operatorId = null): PendingRequest
    {
        $base = rtrim((string) config('gateway.base_url'), '/');
        if ($base === '' || !config('gateway.client_id') || !config('gateway.api_key')) {
            throw new RuntimeException('Gateway API configuration is incomplete. Ask a portal administrator to check the server configuration.');
        }
        if (app()->environment('production') && !str_starts_with($base, 'https://')) {
            throw new RuntimeException('Gateway API must use HTTPS in production.');
        }

        $headers = ['X-Client-Id' => config('gateway.client_id'), 'X-Api-Key' => config('gateway.api_key'), 'Accept' => 'application/json'];
        if ($operatorId !== null) {
            if (strlen($operatorId) < 1 || strlen($operatorId) > 50) throw new RuntimeException('The authenticated operator ID is invalid.');
            $headers['X-Operator-Id'] = $operatorId;
        }

        return Http::baseUrl($base . '/' . trim(config('gateway.api_prefix'), '/') . '/')
            ->withHeaders($headers)->acceptJson()->asJson()
            ->connectTimeout((int) config('gateway.connect_timeout', 10))
            ->timeout((int) config('gateway.timeout', 30))
            ->withOptions(['verify' => (bool) config('gateway.verify_ssl', true)]);
    }

    protected function unwrap(Response $response): array
    {
        $json = $response->json();
        $payload = is_array($json) ? $json : [];
        $correlationId = $response->header('X-Correlation-ID') ?? $response->header('X-Request-ID') ?? data_get($payload, 'correlationId');
        if (!$response->successful()) {
            Log::warning('Gateway API request failed.', ['status' => $response->status(), 'correlation_id' => $correlationId, 'gateway_message' => mb_substr((string) data_get($payload, 'message', 'Gateway request failed.'), 0, 300)]);
            $message = match ($response->status()) {
                400 => (string) data_get($payload, 'message', 'The gateway rejected one or more fields.'),
                401 => 'Gateway authentication failed. Ask an administrator to verify the API credentials.',
                403 => 'The gateway denied this operation for the configured admin client.',
                404 => 'The requested gateway record was not found.',
                409 => (string) data_get($payload, 'message', 'The gateway record is in a state that does not allow this action.'),
                422 => (string) data_get($payload, 'message', 'Gateway configuration or business validation is incomplete.'),
                default => 'The gateway could not complete the request. Contact support if the issue persists.',
            };
            if ($correlationId) $message .= ' Reference: ' . $correlationId;
            throw new RuntimeException($message);
        }
        return is_array($json) ? $json : ['data' => $json];
    }

    public function payments(array $filters = []): array
    {
        return $this->unwrap($this->request()->get('v1/payments', array_filter($filters, fn ($v) => $v !== null && $v !== '')));
    }

    public function billing(string $clientId, string $period): array
    {
        return $this->unwrap($this->request()->get('v1/billing', ['clientId' => $clientId, 'period' => $period]));
    }

    public function billingForClient(string $clientId, string $period, ?string $operatorId = null): array
    {
        $request = $operatorId === null ? $this->request() : $this->request($operatorId);
        return $this->unwrap($request->get('v1/billing', ['clientId' => $clientId, 'period' => $period]));
    }

    /** Fetch a bounded page of client statements with limited concurrency. */
    public function billingForClients(array $clientIds, string $period): array
    {
        $this->request(); // Validate the shared gateway configuration before pooling.
        $base = rtrim((string) config('gateway.base_url'), '/').'/'.trim(config('gateway.api_prefix'), '/').'/v1/billing';
        $headers = ['X-Client-Id' => config('gateway.client_id'), 'X-Api-Key' => config('gateway.api_key'), 'Accept' => 'application/json'];
        $results = [];

        foreach (array_chunk(array_values($clientIds), 5) as $chunkIndex => $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $chunkIndex, $headers, $base, $period) {
                foreach ($chunk as $index => $clientId) {
                    $pool->as('client_'.$chunkIndex.'_'.$index)
                        ->withHeaders($headers)
                        ->acceptJson()
                        ->asJson()
                        ->connectTimeout((int) config('gateway.connect_timeout', 10))
                        ->timeout((int) config('gateway.timeout', 30))
                        ->withOptions(['verify' => (bool) config('gateway.verify_ssl', true)])
                        ->get($base, ['clientId' => $clientId, 'period' => $period]);
                }
            }, 5);

            foreach ($chunk as $index => $clientId) {
                $response = $responses['client_'.$chunkIndex.'_'.$index] ?? null;
                try {
                    if ($response instanceof \Throwable) throw $response;
                    if (!$response instanceof Response) throw new RuntimeException('The billing response was unavailable.');
                    $results[$clientId] = $this->unwrap($response);
                } catch (\Throwable $exception) {
                    $results[$clientId] = ['_error' => $exception->getMessage()];
                }
            }
        }

        return $results;
    }

    public function chargeQuote(string $service, string $amount): array
    {
        return $this->unwrap($this->request()->get('v1/charges', compact('service', 'amount')));
    }

    public function closeBilling(string $period, ?string $clientId, string $operatorId): array
    {
        $payload = ['period' => $period];
        if ($clientId) $payload['clientId'] = $clientId;
        return $this->unwrap($this->request($operatorId)->post('v1/billing/close', $payload));
    }

    public function billingDecision(string $clientId, string $period, string $decision, string $operatorId): array
    {
        return $this->unwrap($this->request($operatorId)->post('v1/billing/decision', ['clientId' => $clientId, 'period' => $period, 'decision' => $decision]));
    }

    public function createPayout(string $period, string $operatorId): array
    {
        return $this->unwrap($this->request($operatorId)->post('v1/payouts', ['period' => $period]));
    }

    public function payout(string $batchId): array
    {
        return $this->unwrap($this->request()->get('v1/payouts/' . rawurlencode($batchId)));
    }

    public function refreshPayout(string $batchId, string $operatorId): array
    {
        return $this->unwrap($this->request($operatorId)->post('v1/payouts/' . rawurlencode($batchId) . '/refresh'));
    }

    public function reconcilePayout(string $batchId, string $operatorId): array
    {
        return $this->unwrap($this->request($operatorId)->post('v1/payouts/' . rawurlencode($batchId) . '/reconcile'));
    }

    public function healthCheck(): array
    {
        return $this->chargeQuote('LUKU', '75000');
    }
}
