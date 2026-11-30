<?php

namespace App\Services;

use App\Support\PaymentStatus;
use Carbon\CarbonImmutable;

class ClientPortfolioReportService
{
    private const PAGE_SIZE = 200;
    private const MAX_PAYMENT_PAGES = 50;

    public function forPeriod(string $period, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown): array
    {
        $firstDay = CarbonImmutable::createFromFormat('!Y-m', $period);
        $fromDate = $firstDay->toDateString();
        $toDate = $firstDay->endOfMonth()->toDateString();
        if ($firstDay->format('Y-m') === now()->format('Y-m')) {
            $toDate = now()->toDateString();
        }

        $filters = ['service' => 'ALL', 'status' => 'ALL', 'fromDate' => $fromDate, 'toDate' => $toDate, 'pageSize' => self::PAGE_SIZE];
        $first = $gateway->payments($filters + ['page' => 1]);
        $totalRecords = max(0, (int) ($first['totalRecords'] ?? count($first['payments'] ?? [])));
        $totalPages = max(1, (int) ceil($totalRecords / self::PAGE_SIZE));
        $pagesToRead = min($totalPages, self::MAX_PAYMENT_PAGES);
        $clients = [];
        $recordsRead = 0;

        for ($page = 1; $page <= $pagesToRead; $page++) {
            $result = $page === 1 ? $first : $gateway->payments($filters + ['page' => $page]);
            $payments = $result['payments'] ?? [];
            if (!is_array($payments) || $payments === []) break;
            $breakdowns = $feeBreakdown->forPayments($payments);

            foreach ($payments as $index => $payment) {
                $recordsRead++;
                $clientId = trim((string) ($payment['clientId'] ?? ''));
                if ($clientId === '') continue;

                if (!isset($clients[$clientId])) {
                    $clients[$clientId] = [
                        'clientId' => $clientId,
                        'transactionCount' => 0,
                        'successfulTransactions' => 0,
                        'pendingTransactions' => 0,
                        'billingEligibleTransactions' => 0,
                        'principalAmount' => 0.0,
                        'gatewayFees' => 0.0,
                        'nmbShare' => 0.0,
                        'craftSettlement' => 0.0,
                        'craftShare' => 0.0,
                        'clientShare' => 0.0,
                    ];
                }
                $clients[$clientId]['transactionCount']++;
                $status = PaymentStatus::normalize($payment['status'] ?? '');
                if (PaymentStatus::isSuccessful($status)) $clients[$clientId]['successfulTransactions']++;
                if ($status === 'PENDING') $clients[$clientId]['pendingTransactions']++;
                // Billing only accrues fees for SUCCESS. ACCEPTED remains successful in the portal UI.
                if ($status === 'SUCCESS') {
                    $clients[$clientId]['billingEligibleTransactions']++;
                    $clients[$clientId]['principalAmount'] += (float) ($payment['amount'] ?? 0);
                    $clients[$clientId]['gatewayFees'] += (float) ($payment['transactionFee'] ?? 0);
                    $band = $breakdowns[$index] ?? null;
                    if (is_array($band)) {
                        $clients[$clientId]['nmbShare'] += (float) $band['nmb_share'];
                        $clients[$clientId]['craftSettlement'] += (float) $band['craft_settlement'];
                        $clients[$clientId]['craftShare'] += (float) $band['craft_share'];
                        $clients[$clientId]['clientShare'] += (float) $band['client_share'];
                    }
                }
            }
        }

        ksort($clients, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'clients' => array_values($clients),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'totalRecords' => $totalRecords,
            'recordsRead' => $recordsRead,
            'partial' => $totalRecords > $recordsRead || $totalPages > self::MAX_PAYMENT_PAGES,
            'pageLimit' => self::PAGE_SIZE * self::MAX_PAYMENT_PAGES,
        ];
    }
}
