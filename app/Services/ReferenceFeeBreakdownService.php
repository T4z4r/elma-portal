<?php

namespace App\Services;

use App\Models\ReferenceChargeBracket;
use Carbon\CarbonImmutable;
use Throwable;

class ReferenceFeeBreakdownService
{
    /**
     * Resolve local reference schedule values for a page/report of gateway payments.
     * Returned values are estimates from the published schedule, not gateway charges.
     */
    public function forPayments(array $payments): array
    {
        try {
            $bandsByService = ReferenceChargeBracket::query()
                ->orderByDesc('effective_from')
                ->orderByDesc('schedule_version')
                ->orderBy('minimum_amount')
                ->get()
                ->groupBy(fn (ReferenceChargeBracket $band) => strtoupper($band->service));
        } catch (Throwable) {
            return array_fill(0, count($payments), null);
        }

        $result = [];
        foreach (array_values($payments) as $index => $payment) {
            $service = strtoupper(trim((string) ($payment['service'] ?? '')));
            $amount = (float) ($payment['amount'] ?? 0);
            if ($amount < 0 || !in_array($service, ['GEPG', 'LUKU'], true)) {
                $result[$index] = null;
                continue;
            }

            try {
                $asOf = !empty($payment['paymentDate'])
                    ? CarbonImmutable::parse($payment['paymentDate'])->toDateString()
                    : now()->toDateString();
            } catch (Throwable) {
                $asOf = now()->toDateString();
            }

            $bands = $bandsByService->get($service, collect());
            $eligible = $bands->filter(fn (ReferenceChargeBracket $band) => $band->effective_from?->toDateString() <= $asOf);
            if ($eligible->isEmpty()) {
                $result[$index] = null;
                continue;
            }

            $effectiveDate = $eligible->max(fn (ReferenceChargeBracket $band) => $band->effective_from->toDateString());
            $currentBands = $eligible->filter(fn (ReferenceChargeBracket $band) => $band->effective_from->toDateString() === $effectiveDate);
            $version = $currentBands->max('schedule_version');
            $currentBands = $currentBands->where('schedule_version', $version);
            $band = $currentBands->first(fn (ReferenceChargeBracket $item) =>
                (float) $item->minimum_amount <= $amount &&
                (is_null($item->maximum_amount) || (float) $item->maximum_amount >= $amount)
            );

            if (!$band && $service === 'GEPG' && $amount < 10000) {
                $result[$index] = [
                    'range' => 'Below TZS 10,000 (no fee band)',
                    'fee' => 0.0,
                    'nmb_share' => 0.0,
                    'craft_settlement' => 0.0,
                    'craft_share' => 0.0,
                    'client_share' => 0.0,
                    'schedule_version' => $version,
                    'effective_from' => $effectiveDate,
                    'source_page' => $currentBands->first()?->source_page,
                ];
                continue;
            }

            if (!$band) {
                $result[$index] = null;
                continue;
            }

            $fee = (float) $band->transaction_fee;
            $nmbShare = (float) $band->nmb_share;
            $clientShare = (float) $band->client_share;
            $craftSettlement = max(0.0, $fee - $nmbShare);
            $result[$index] = [
                'range' => number_format((float) $band->minimum_amount, 2).' – '.(is_null($band->maximum_amount) ? 'and above' : number_format((float) $band->maximum_amount, 2)),
                'fee' => $fee,
                'nmb_share' => $nmbShare,
                'craft_settlement' => $craftSettlement,
                'craft_share' => max(0.0, $craftSettlement - $clientShare),
                'client_share' => $clientShare,
                'schedule_version' => $band->schedule_version,
                'effective_from' => $band->effective_from->toDateString(),
                'source_page' => $band->source_page,
            ];
        }

        return $result;
    }
}
