<?php

namespace App\Http\Controllers;

use App\Services\ClientPortfolioReportService;
use App\Services\GatewayApiService;
use App\Services\ReferenceFeeBreakdownService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

class ClientPortfolioController extends Controller
{
    private const CLIENTS_PER_PAGE = 10;

    public function index(Request $request, GatewayApiService $gateway, ClientPortfolioReportService $reportService, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'clientId' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'transactionPage' => ['nullable', 'integer', 'min:1'],
        ]);
        $period = $filters['period'] ?? now()->format('Y-m');
        $selectedClientId = trim((string) ($filters['clientId'] ?? ''));
        $error = null;
        $report = ['clients' => [], 'fromDate' => null, 'toDate' => null, 'totalRecords' => 0, 'recordsRead' => 0, 'partial' => false, 'pageLimit' => 10000];
        $billingStatements = [];

        try {
            $report = $reportService->forPeriod($period, $gateway);
            $allClients = collect($report['clients']);
            $clientPage = max(1, (int) ($filters['page'] ?? 1));
            $paginator = new LengthAwarePaginator(
                $allClients->forPage($clientPage, self::CLIENTS_PER_PAGE)->values(),
                $allClients->count(),
                self::CLIENTS_PER_PAGE,
                $clientPage,
                ['path' => route('clients.index'), 'query' => ['period' => $period]]
            );

            $clientIds = $paginator->getCollection()->pluck('clientId')->all();
            if ($clientIds !== []) $billingStatements = $gateway->billingForClients($clientIds, $period);

            $paginator->setCollection($paginator->getCollection()->map(function (array $client) use ($billingStatements): array {
                $statement = $billingStatements[$client['clientId']] ?? null;
                $client['statement'] = is_array($statement) && !isset($statement['_error']) ? $statement : null;
                $client['statementError'] = isset($statement['_error']);
                return $client;
            }));
        } catch (Throwable $exception) {
            report($exception);
            $error = 'The portfolio report could not be loaded. Check gateway connectivity and try again.';
            $paginator = new LengthAwarePaginator([], 0, self::CLIENTS_PER_PAGE);
        }

        $clientStatement = null;
        $statementError = null;
        $clientTransactions = [];
        $transactionBreakdowns = [];
        $transactionsError = null;
        $transactionCount = 0;
        $transactionPage = max(1, (int) ($filters['transactionPage'] ?? 1));
        $previousTransactionsUrl = null;
        $nextTransactionsUrl = null;
        if ($selectedClientId !== '') {
            $clientStatement = $billingStatements[$selectedClientId] ?? null;
            if (is_array($clientStatement) && isset($clientStatement['_error'])) $clientStatement = null;
            if ($clientStatement === null) {
                try {
                    $clientStatement = $gateway->billingForClient($selectedClientId, $period);
                } catch (Throwable $exception) {
                    report($exception);
                    $statementError = 'The billing statement could not be loaded for this client and period.';
                }
            }

            try {
                $start = CarbonImmutable::createFromFormat('!Y-m', $period);
                $fromDate = $report['fromDate'] ?? $start->toDateString();
                $toDate = $report['toDate'] ?? ($start->format('Y-m') === now()->format('Y-m') ? now()->toDateString() : $start->endOfMonth()->toDateString());
                $transactionResult = $gateway->payments([
                    'clientId' => $selectedClientId, 'service' => 'ALL', 'status' => 'ALL',
                    'fromDate' => $fromDate, 'toDate' => $toDate, 'page' => $transactionPage, 'pageSize' => 20,
                ]);
                $clientTransactions = is_array($transactionResult['payments'] ?? null) ? $transactionResult['payments'] : [];
                $transactionCount = max(0, (int) ($transactionResult['totalRecords'] ?? count($clientTransactions)));
                $lastTransactionPage = max(1, (int) ceil($transactionCount / 20));
                $transactionPage = min($transactionPage, $lastTransactionPage);
                $previousTransactionsUrl = $transactionPage > 1 ? route('clients.index', ['period' => $period, 'clientId' => $selectedClientId, 'transactionPage' => $transactionPage - 1]).'#client-details' : null;
                $nextTransactionsUrl = $transactionPage < $lastTransactionPage ? route('clients.index', ['period' => $period, 'clientId' => $selectedClientId, 'transactionPage' => $transactionPage + 1]).'#client-details' : null;
                $transactionBreakdowns = $feeBreakdown->forPayments($clientTransactions);
            } catch (Throwable $exception) {
                report($exception);
                $transactionsError = 'Client transactions could not be loaded for the selected period.';
            }
        }

        return view('clients.portfolio', compact('period', 'report', 'paginator', 'error', 'selectedClientId', 'clientStatement', 'statementError', 'clientTransactions', 'transactionBreakdowns', 'transactionsError', 'transactionCount', 'transactionPage', 'previousTransactionsUrl', 'nextTransactionsUrl'));
    }
}
