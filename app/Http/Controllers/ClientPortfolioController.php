<?php

namespace App\Http\Controllers;

use App\Services\ClientPortfolioReportService;
use App\Services\GatewayApiService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

class ClientPortfolioController extends Controller
{
    private const CLIENTS_PER_PAGE = 10;

    public function index(Request $request, GatewayApiService $gateway, ClientPortfolioReportService $reportService)
    {
        $filters = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $period = $filters['period'] ?? now()->format('Y-m');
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
                ['path' => route('clients.portfolio'), 'query' => ['period' => $period]]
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

        return view('clients.portfolio', compact('period', 'report', 'paginator', 'error'));
    }
}
