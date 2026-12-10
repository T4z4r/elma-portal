<?php

namespace App\Http\Controllers;

use App\Models\TestTransaction;
use App\Services\GatewayApiService;
use App\Services\ReferenceFeeBreakdownService;
use App\Support\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Throwable;

class ClientPortalController extends Controller
{
    public function dashboard(Request $request, GatewayApiService $gateway)
    {
        $clientId = $request->user('client')->client_id;
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $payments = [];
        $totalRecords = 0;
        $error = null;

        try {
            $result = $gateway->payments([
                'clientId' => $clientId,
                'fromDate' => $from,
                'toDate' => $to,
                'page' => 1,
                'pageSize' => 10,
            ]);
            $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            $totalRecords = max(0, (int) ($result['totalRecords'] ?? count($payments)));
        } catch (Throwable $exception) {
            report($exception);
            $error = 'Your recent transactions could not be loaded. Please try again later or contact your client administrator.';
        }

        $successful = collect($payments)->filter(fn ($payment) => PaymentStatus::isSuccessful($payment['status'] ?? ''));
        $summary = [
            'transactions' => $totalRecords,
            'successful' => $successful->count(),
            'amount' => (float) $successful->sum(fn ($payment) => (float) ($payment['amount'] ?? 0)),
            'fees' => (float) $successful->sum(fn ($payment) => (float) ($payment['transactionFee'] ?? 0)),
        ];

        $period = now()->format('Y-m');
        $statement = null;
        $billingError = null;
        try {
            $statement = $gateway->billingForClient($clientId, $period);
        } catch (Throwable $exception) {
            report($exception);
            $billingError = 'Your current billing summary is temporarily unavailable.';
        }

        return view('client.dashboard', compact('payments', 'summary', 'error', 'period', 'statement', 'billingError', 'from', 'to'));
    }

    public function transactions(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'service' => ['nullable', 'in:ALL,GEPG,LUKU'],
            'status' => ['nullable', 'in:ALL,SUCCESS,FAILED,PENDING,ACCEPTED,REVERSED'],
            'fromDate' => ['nullable', 'date_format:Y-m-d'],
            'toDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
            'page' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'in:gateway,test'],
        ]);
        $clientUser = $request->user('client');
        $filters = array_merge(['service' => 'ALL', 'status' => 'ALL', 'page' => 1, 'pageSize' => 50], $filters, ['clientId' => $clientUser->client_id]);
        $payments = [];
        $totalRecords = 0;
        $error = null;
        $previousUrl = $nextUrl = null;

        if (($filters['source'] ?? 'gateway') === 'test') {
            $query = TestTransaction::query()->where('client_id', $clientUser->client_id);
            if ($filters['service'] !== 'ALL') $query->where('service', $filters['service']);
            if ($filters['status'] !== 'ALL') $query->where('status', $filters['status']);
            if (!empty($filters['fromDate'])) $query->whereDate('payment_date', '>=', $filters['fromDate']);
            if (!empty($filters['toDate'])) $query->whereDate('payment_date', '<=', $filters['toDate']);
            $totalRecords = $query->count();
            $lastPage = max(1, (int) ceil($totalRecords / $filters['pageSize']));
            $page = min((int) $filters['page'], $lastPage);
            $filters['page'] = $page;
            $payments = $query->orderByDesc('payment_date')->forPage($page, $filters['pageSize'])->get()->map(fn (TestTransaction $transaction): array => [
                'transactionId' => $transaction->transaction_id,
                'clientId' => $transaction->client_id,
                'service' => $transaction->service,
                'amount' => (float) $transaction->amount,
                'transactionFee' => (float) $transaction->transaction_fee,
                'totalPaid' => (float) $transaction->total_paid,
                'status' => $transaction->status,
                'paymentDate' => $transaction->payment_date?->toIso8601String(),
                'testData' => true,
            ])->all();
            $breakdowns = $feeBreakdown->forPayments($payments);
            $previousUrl = $page > 1 ? route('client.transactions', array_merge($filters, ['page' => $page - 1])) : null;
            $nextUrl = $page < $lastPage ? route('client.transactions', array_merge($filters, ['page' => $page + 1])) : null;

            return view('client.transactions', compact('payments', 'breakdowns', 'filters', 'totalRecords', 'error', 'previousUrl', 'nextUrl'));
        }

        try {
            $gatewayFilters = $filters;
            unset($gatewayFilters['source']);
            $result = $gateway->payments($gatewayFilters);
            $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            $totalRecords = max(0, (int) ($result['totalRecords'] ?? count($payments)));
            $lastPage = max(1, (int) ceil($totalRecords / $filters['pageSize']));
            $page = min((int) $filters['page'], $lastPage);
            $filters['page'] = $page;
            if ($page !== (int) ($request->input('page', 1))) {
                $gatewayFilters['page'] = $page;
                $result = $gateway->payments($gatewayFilters);
                $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            }
            $previousUrl = $page > 1 ? route('client.transactions', array_merge($filters, ['page' => $page - 1])) : null;
            $nextUrl = $page < $lastPage ? route('client.transactions', array_merge($filters, ['page' => $page + 1])) : null;
        } catch (Throwable $exception) {
            report($exception);
            $error = 'Your transactions could not be loaded. Please try again later or contact your client administrator.';
        }

        $breakdowns = $feeBreakdown->forPayments($payments);
        return view('client.transactions', compact('payments', 'breakdowns', 'filters', 'totalRecords', 'error', 'previousUrl', 'nextUrl'));
    }

    public function billing(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $data = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'transactionPage' => ['nullable', 'integer', 'min:1'],
        ]);
        $period = $data['period'] ?? now()->format('Y-m');
        $clientId = (string) $request->user('client')->client_id;
        $statement = null;
        $error = null;
        $transactions = [];
        $breakdowns = [];
        $successfulTransactionTotal = 0;
        $billableTransactionCount = 0;
        $transactionsError = null;
        $previousTransactionsUrl = $nextTransactionsUrl = null;
        $page = max(1, (int) ($data['transactionPage'] ?? 1));
        $lastPage = 1;
        $start = CarbonImmutable::createFromFormat('!Y-m', $period)->startOfMonth();
        $end = $start->endOfMonth()->min(CarbonImmutable::now());

        try {
            $statement = $gateway->billingForClient($clientId, $period);
        } catch (Throwable $exception) {
            report($exception);
            $error = 'Your billing statement could not be loaded. Please try again later or contact your client administrator.';
        }

        try {
            $filters = [
                'clientId' => $clientId,
                'service' => 'ALL',
                'status' => 'SUCCESS',
                'fromDate' => $start->toDateString(),
                'toDate' => $end->toDateString(),
                'pageSize' => 25,
            ];
            $result = $gateway->payments($filters + ['page' => $page]);
            $successfulTransactionTotal = max(0, (int) ($result['totalRecords'] ?? count($result['payments'] ?? [])));
            $lastPage = max(1, (int) ceil($successfulTransactionTotal / 25));
            if ($page > $lastPage) {
                $page = $lastPage;
                $result = $gateway->payments($filters + ['page' => $page]);
            }
            $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            $transactions = array_values(array_filter($payments, fn (array $payment): bool => (float) ($payment['transactionFee'] ?? 0) > 0));
            $billableTransactionCount = count($transactions);
            $breakdowns = $feeBreakdown->forPayments($transactions);
            $baseQuery = ['period' => $period];
            $previousTransactionsUrl = $page > 1 ? route('client.billing', $baseQuery + ['transactionPage' => $page - 1]).'#billable-transactions' : null;
            $nextTransactionsUrl = $page < $lastPage ? route('client.billing', $baseQuery + ['transactionPage' => $page + 1]).'#billable-transactions' : null;
        } catch (Throwable $exception) {
            report($exception);
            $transactionsError = 'Billable transactions could not be loaded for this period.';
        }

        $statementDistribution = is_array($statement['distribution'] ?? null) ? $statement['distribution'] : [];
        $craftFeeReceived = $this->numericValue($statement, ['craftShare', 'craft_share', 'craftFeeReceived', 'craft_fee_received', 'craftReceived'])
            ?? $this->numericValue($statementDistribution, ['craftShare', 'craft_share', 'craftSiliconShare', 'craft_silicon_share', 'craft']);
        if ($craftFeeReceived === null) {
            $craftSettlement = $this->numericValue($statement, ['craftSettlement', 'craft_settlement'])
                ?? $this->numericValue($statementDistribution, ['craftSettlement', 'craft_settlement']);
            $clientShare = $this->numericValue($statement, ['clientShare', 'client_share', 'clientCommission', 'client_commission'])
                ?? $this->numericValue($statementDistribution, ['clientShare', 'client_share']);
            if ($craftSettlement !== null && $clientShare !== null) $craftFeeReceived = max(0, $craftSettlement - $clientShare);
        }
        $clientFeeReceived = $this->numericValue($statement, ['clientCommission', 'client_commission', 'clientShare', 'client_share', 'clientFeeReceived', 'client_fee_received'])
            ?? $this->numericValue($statementDistribution, ['clientShare', 'client_share']);
        $craftSettlement = $this->numericValue($statement, ['craftSettlement', 'craft_settlement'])
            ?? $this->numericValue($statementDistribution, ['craftSettlement', 'craft_settlement']);
        if ($craftSettlement === null && $craftFeeReceived !== null && $clientFeeReceived !== null) {
            $craftSettlement = $craftFeeReceived + $clientFeeReceived;
        }
        $billingBreakdown = [
            'successfulTransactions' => $statement['successfulTransactions'] ?? null,
            'transactionCharges' => $statement['totalTransactionFees'] ?? null,
            'craftSettlement' => $craftSettlement,
            'craftFeeReceived' => $craftFeeReceived,
            'clientFeeReceived' => $clientFeeReceived,
            'adjustments' => $statement['adjustments'] ?? null,
            'taxAmount' => $statement['taxAmount'] ?? null,
            'netPayable' => $statement['netPayable'] ?? null,
            'taxStatus' => $statement['taxStatus'] ?? null,
            'billingStatus' => $statement['billingStatus'] ?? null,
            'paymentStatus' => $statement['paymentStatus'] ?? null,
        ];

        return view('client.billing', compact(
            'statement', 'billingBreakdown', 'period', 'error', 'transactions',
            'breakdowns', 'successfulTransactionTotal', 'billableTransactionCount', 'transactionsError',
            'previousTransactionsUrl', 'nextTransactionsUrl', 'page', 'lastPage'
        ));
    }

    private function numericValue(array|null $data, array $keys): ?float
    {
        if (!is_array($data)) return null;
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_numeric($data[$key])) return (float) $data[$key];
        }
        return null;
    }
}
