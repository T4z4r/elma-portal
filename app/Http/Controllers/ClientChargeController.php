<?php

namespace App\Http\Controllers;

use App\Models\ReferenceChargeBracket;
use App\Services\GatewayApiService;
use Illuminate\Http\Request;
use Throwable;

class ClientChargeController extends Controller
{
    public function calculator(Request $request, GatewayApiService $gateway)
    {
        $data = $request->validate([
            'service' => ['nullable', 'in:GEPG,LUKU'],
            'amount' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);
        $quote = null;
        $error = null;

        if (!empty($data['service']) && !empty($data['amount'])) {
            try {
                $response = $gateway->chargeQuote($data['service'], (string) $data['amount']);
                $distribution = is_array($response['distribution'] ?? null) ? $response['distribution'] : [];
                $craftReceived = $this->numericValue($distribution, ['craftShare', 'craft_share', 'craftSiliconShare', 'craft_silicon_share', 'craft']);
                $clientReceived = $this->numericValue($distribution, ['clientShare', 'client_share']);
                $craftSettlement = $this->numericValue($distribution, ['craftSettlement', 'craft_settlement']);
                if ($craftReceived === null && $craftSettlement !== null && $clientReceived !== null) {
                    $craftReceived = max(0, $craftSettlement - $clientReceived);
                }
                $shareSource = 'Gateway quote';

                if ($craftReceived === null || $clientReceived === null) {
                    $referenceShares = $this->referenceShares($data['service'], (float) $data['amount']);
                    $craftReceived ??= $referenceShares['craftReceived'] ?? null;
                    $clientReceived ??= $referenceShares['clientReceived'] ?? null;
                    if ($referenceShares) $shareSource = 'Reference schedule estimate';
                }

                $quote = [
                    'amount' => $response['amount'] ?? null,
                    'transactionFee' => $response['transactionFee'] ?? null,
                    'totalPayable' => $response['totalPayable'] ?? null,
                    'craftReceived' => $craftReceived,
                    'clientReceived' => $clientReceived,
                    'shareSource' => $shareSource,
                ];
            } catch (Throwable $exception) {
                report($exception);
                $error = 'A transaction charge quote is temporarily unavailable. Please try again later.';
            }
        }

        return view('client.charges.calculator', [
            'service' => $data['service'] ?? 'LUKU',
            'amount' => $data['amount'] ?? '',
            'quote' => $quote,
            'error' => $error,
        ]);
    }

    public function bands(Request $request)
    {
        $filters = $request->validate(['service' => ['nullable', 'in:ALL,GEPG,LUKU']]);
        $service = $filters['service'] ?? 'ALL';
        $brackets = ReferenceChargeBracket::query()
            ->select(['service', 'minimum_amount', 'maximum_amount', 'transaction_fee', 'nmb_share', 'client_share', 'effective_from'])
            ->when($service !== 'ALL', fn ($query) => $query->where('service', $service))
            ->orderBy('service')
            ->orderBy('minimum_amount')
            ->get()
            ->map(fn (ReferenceChargeBracket $band): array => [
                'service' => $band->service,
                'minimum_amount' => (float) $band->minimum_amount,
                'maximum_amount' => is_null($band->maximum_amount) ? null : (float) $band->maximum_amount,
                'transaction_fee' => (float) $band->transaction_fee,
                'craft_received' => max(0, (float) $band->transaction_fee - (float) $band->nmb_share - (float) $band->client_share),
                'client_received' => (float) $band->client_share,
                'effective_from' => $band->effective_from,
            ])
            ->groupBy('service');

        return view('client.charges.bands', compact('brackets', 'service'));
    }

    private function numericValue(array $data, array $keys): ?float
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_numeric($data[$key])) return (float) $data[$key];
        }

        return null;
    }

    private function referenceShares(string $service, float $amount): ?array
    {
        try {
            $band = ReferenceChargeBracket::query()
                ->where('service', $service)
                ->where('minimum_amount', '<=', $amount)
                ->where(fn ($query) => $query->whereNull('maximum_amount')->orWhere('maximum_amount', '>=', $amount))
                ->whereDate('effective_from', '<=', now()->toDateString())
                ->orderByDesc('effective_from')
                ->orderByDesc('schedule_version')
                ->first();
        } catch (Throwable $exception) {
            report($exception);
            return null;
        }

        if (!$band) return null;

        return [
            'craftReceived' => max(0, (float) $band->transaction_fee - (float) $band->nmb_share - (float) $band->client_share),
            'clientReceived' => (float) $band->client_share,
        ];
    }
}
