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
    private const TRANSACTIONS_PER_PAGE = 20;

    public function index(Request $request, GatewayApiService $gateway, ClientPortfolioReportService $reportService, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'clientId' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $period = $filters['period'] ?? now()->format('Y-m');
        $clientId = trim((string) ($filters['clientId'] ?? ''));
        if ($clientId !== '') return redirect()->route('clients.show', ['clientId' => $clientId, 'period' => $period]);

        $error = null;
        $report = ['clients' => [], 'fromDate' => null, 'toDate' => null, 'totalRecords' => 0, 'recordsRead' => 0, 'partial' => false, 'pageLimit' => 10000];

        try {
            $report = $reportService->forPeriod($period, $gateway, $feeBreakdown);
            $allClients = collect($report['clients']);
            $page = max(1, (int) ($filters['page'] ?? 1));
            $paginator = new LengthAwarePaginator(
                $allClients->forPage($page, self::CLIENTS_PER_PAGE)->values(),
                $allClients->count(),
                self::CLIENTS_PER_PAGE,
                $page,
                ['path' => route('clients.index'), 'query' => ['period' => $period]]
            );

            $clientIds = $paginator->getCollection()->pluck('clientId')->all();
            $billingStatements = $clientIds !== [] ? $gateway->billingForClients($clientIds, $period) : [];
            $paginator->setCollection($paginator->getCollection()->map(function (array $client) use ($billingStatements): array {
                $statement = $billingStatements[$client['clientId']] ?? null;
                $client['statement'] = is_array($statement) && !isset($statement['_error']) ? $statement : null;
                $client['statementError'] = isset($statement['_error']);
                return $client;
            }));
        } catch (Throwable $exception) {
            report($exception);
            $error = 'The client report could not be loaded. Check gateway connectivity and try again.';
            $paginator = new LengthAwarePaginator([], 0, self::CLIENTS_PER_PAGE);
        }

        return view('clients.portfolio', compact('period', 'report', 'paginator', 'error'));
    }

    public function show(Request $request, string $clientId, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'transactionPage' => ['nullable', 'integer', 'min:1'],
        ]);
        $period = $filters['period'] ?? now()->format('Y-m');
        $page = max(1, (int) ($filters['transactionPage'] ?? 1));
        $statement = null;
        $statementError = null;
        $transactions = [];
        $transactionBreakdowns = [];
        $transactionsError = null;
        $totalTransactions = 0;
        $previousTransactionsUrl = null;
        $nextTransactionsUrl = null;

        try {
            $statement = $gateway->billingForClient($clientId, $period);
        } catch (Throwable $exception) {
            report($exception);
            $statementError = 'The billing statement could not be loaded for this client and period.';
        }

        try {
            $start = CarbonImmutable::createFromFormat('!Y-m', $period);
            $fromDate = $start->toDateString();
            $toDate = $start->format('Y-m') === now()->format('Y-m') ? now()->toDateString() : $start->endOfMonth()->toDateString();
            $filters = ['clientId' => $clientId, 'service' => 'ALL', 'status' => 'ALL', 'fromDate' => $fromDate, 'toDate' => $toDate, 'pageSize' => self::TRANSACTIONS_PER_PAGE];
            $result = $gateway->payments($filters + ['page' => $page]);
            $totalTransactions = max(0, (int) ($result['totalRecords'] ?? count($result['payments'] ?? [])));
            $lastPage = max(1, (int) ceil($totalTransactions / self::TRANSACTIONS_PER_PAGE));
            if ($page > $lastPage) {
                $page = $lastPage;
                $result = $gateway->payments($filters + ['page' => $page]);
            }
            $transactions = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            $transactionBreakdowns = $feeBreakdown->forPayments($transactions);
            $previousTransactionsUrl = $page > 1 ? route('clients.show', ['clientId' => $clientId, 'period' => $period, 'transactionPage' => $page - 1]).'#client-transactions' : null;
            $nextTransactionsUrl = $page < $lastPage ? route('clients.show', ['clientId' => $clientId, 'period' => $period, 'transactionPage' => $page + 1]).'#client-transactions' : null;
        } catch (Throwable $exception) {
            report($exception);
            $transactionsError = 'Client transactions could not be loaded for the selected period.';
        }

        return view('clients.detail', compact('clientId', 'period', 'statement', 'statementError', 'transactions', 'transactionBreakdowns', 'transactionsError', 'totalTransactions', 'previousTransactionsUrl', 'nextTransactionsUrl'));
    }
}
